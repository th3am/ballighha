import { promises as fs } from 'node:fs'
import path from 'node:path'
import makeWASocket, {
	Browsers,
	DisconnectReason,
	STORIES_JID,
	fetchLatestBaileysVersion,
	useMultiFileAuthState,
	type AnyRegularMessageContent,
	type UserFacingSocketConfig,
	type WAMessage,
	type WAMessageKey,
	type WASocket
} from 'baileys'
import type { Logger } from 'pino'
import qrcode from 'qrcode-terminal'
import { resolveAudience, type AudienceModeOption, type AudienceResolution, type StatusPrivacyActionShape } from './audience.js'
import type { AppConfig } from './config.js'
import { ContactBook } from './contacts.js'
import { ApiError, badRequest, conflict, notConnected, notFound } from './errors.js'
import { isPnJid, jidUser, toUserJid } from './jid.js'
import { StatusStore, type StoredStatus } from './status-store.js'
import {
	publishStatus,
	resolveStatusJidList,
	type PublishStatusResult,
	type StatusAudienceRequest,
	type StatusPrivacyState,
	type StatusSendOptions
} from './status.js'

export type ConnectionState = 'starting' | 'connecting' | 'open' | 'close' | 'logged_out'

export interface SessionDisconnectState {
	statusCode?: number
	message?: string
	reconnect: boolean
}

export interface SessionState {
	connection: ConnectionState
	registered: boolean
	me: { id?: string; name?: string; lid?: string } | null
	hasQr: boolean
	hasPairingCode: boolean
	lastDisconnect: SessionDisconnectState | null
	contacts: { total: number; saved: number }
	privacy: {
		statusPrivacySynced: boolean
		action: StatusPrivacyActionShape | null
		settings: Record<string, string> | null
	}
}

interface PrivacyFile {
	action?: StatusPrivacyActionShape
	settings?: Record<string, string>
	updatedAt?: number
}

type LatestVersion = Awaited<ReturnType<typeof fetchLatestBaileysVersion>>['version']

function sanitizePrivacyAction(value: unknown): StatusPrivacyActionShape {
	const raw = (value ?? {}) as Record<string, unknown>
	const mode = raw.mode
	const customLists = Array.isArray(raw.customLists) ? raw.customLists : []
	return {
		mode:
			typeof mode === 'number' || typeof mode === 'string' ? mode : undefined,
		userJid: Array.isArray(raw.userJid)
			? raw.userJid.filter((jid): jid is string => typeof jid === 'string')
			: [],
		customLists: customLists.map(list => {
			const item = (list ?? {}) as Record<string, unknown>
			return {
				listId: typeof item.listId === 'string' ? item.listId : undefined,
				name: typeof item.name === 'string' ? item.name : undefined,
				isSelected: typeof item.isSelected === 'boolean' ? item.isSelected : undefined,
				userJid: Array.isArray(item.userJid)
					? item.userJid.filter((jid): jid is string => typeof jid === 'string')
					: []
			}
		})
	}
}

/**
 * Owns the Baileys socket, the persisted contact book, and the synced Status
 * privacy setting. The HTTP layer only talks to this class.
 */
export interface SessionProfileInfo {
	jid: string | null
	lid: string | null
	phoneNumber: string | null
	name: string | null
	profilePictureUrl: string | null
	profilePicturePreviewUrl: string | null
	about: string | null
	aboutSetAt: string | null
}

export class WhatsAppClient {
	readonly contactBook: ContactBook
	readonly statusStore: StatusStore
	private readonly privacyFile: string
	private privacy: StatusPrivacyState = {}
	private privacySave: Promise<void> = Promise.resolve()

	private sock?: WASocket
	private generation = 0
	private stopped = true
	private reconnectAttempt = 0
	private reconnectTimer?: NodeJS.Timeout
	/** Recent outgoing Status messages, for Baileys retry/decrypt requests. */
	private readonly recentMessages = new Map<string, NonNullable<WAMessage['message']>>()

	private rememberMessage(message: WAMessage): void {
		if (!message.key?.id || !message.message) return
		const key = `${message.key.remoteJid ?? ''}:${message.key.id}`
		this.recentMessages.set(key, message.message)
		const max = 50
		if (this.recentMessages.size > max) {
			const oldest = this.recentMessages.keys().next().value
			if (oldest !== undefined) this.recentMessages.delete(oldest)
		}
	}

	connection: ConnectionState = 'starting'
	qr?: string
	pairingCode?: string
	lastDisconnect?: { statusCode?: number; message?: string; reconnect: boolean }

	constructor(
		private readonly config: AppConfig,
		private readonly logger: Logger
	) {
		this.contactBook = new ContactBook(config.dataDir, logger)
		this.statusStore = new StatusStore(config.dataDir, logger)
		this.privacyFile = path.join(config.dataDir, 'privacy.json')
	}

	private initialized = false

	private async initialize(): Promise<void> {
		if (this.initialized) return
		await fs.mkdir(this.config.authDir, { recursive: true })
		await fs.mkdir(this.config.dataDir, { recursive: true })
		await this.contactBook.load()
		await this.statusStore.load()
		await this.loadPrivacy()
		this.initialized = true
	}

	async start(): Promise<void> {
		await this.initialize()
		this.stopped = false
		await this.connect()
	}

	async stop(): Promise<void> {
		this.stopped = true
		this.generation += 1
		if (this.reconnectTimer) {
			clearTimeout(this.reconnectTimer)
			this.reconnectTimer = undefined
		}
		const sock = this.sock
		this.sock = undefined
		if (sock) {
			try {
				sock.end(undefined)
			} catch (error) {
				this.logger.debug({ err: error }, 'socket end during shutdown failed')
			}
		}
		await this.contactBook.flush()
		await this.statusStore.flush()
		await this.privacySave.catch(() => undefined)
	}

	private async loadPrivacy(): Promise<void> {
		try {
			const raw = await fs.readFile(this.privacyFile, 'utf8')
			const parsed = JSON.parse(raw) as PrivacyFile
			this.privacy = {
				...(parsed.action ? { action: sanitizePrivacyAction(parsed.action) } : {}),
				...(parsed.settings && typeof parsed.settings === 'object'
					? { settings: parsed.settings }
					: {})
			}
		} catch (error) {
			const code = (error as NodeJS.ErrnoException).code
			if (code !== 'ENOENT') {
				this.logger.warn({ err: error }, 'privacy state unreadable; starting empty')
			}
			this.privacy = {}
		}
	}

	private savePrivacy(): Promise<void> {
		const snapshot = JSON.stringify({
			action: this.privacy.action,
			settings: this.privacy.settings,
			updatedAt: Date.now()
		} satisfies PrivacyFile)
		this.privacySave = this.privacySave
			.then(async () => {
				await fs.mkdir(this.config.dataDir, { recursive: true })
				const tmp = `${this.privacyFile}.${process.pid}.tmp`
				await fs.writeFile(tmp, snapshot, 'utf8')
				await fs.rename(tmp, this.privacyFile)
			})
			.catch(error => {
				this.logger.warn({ err: error }, 'failed to save privacy state')
			})
		return this.privacySave
	}

	/** Create a fresh socket. Used on boot, reconnect, and after logout. */
	private async connect(): Promise<void> {
		if (this.stopped) return
		const generation = ++this.generation
		this.connection = 'connecting'
		this.qr = undefined
		this.pairingCode = undefined

		const { state, saveCreds } = await useMultiFileAuthState(this.config.authDir)
		let version: LatestVersion | undefined
		try {
			version = (await fetchLatestBaileysVersion()).version
		} catch (error) {
			this.logger.warn({ err: error }, 'failed to fetch latest Baileys version; using bundled one')
		}

		const socketConfig: UserFacingSocketConfig = {
			auth: state,
			...(version ? { version } : {}),
			logger: this.logger as unknown as UserFacingSocketConfig['logger'],
			printQRInTerminal: false,
			browser: Browsers.ubuntu('Chrome'),
			syncFullHistory: true,
			markOnlineOnConnect: false,
			generateHighQualityLinkPreview: false,
			getMessage: async key => {
				if (!key.id) return undefined
				return this.recentMessages.get(`${key.remoteJid ?? ''}:${key.id}`)
			}
		}
		const sock = makeWASocket(socketConfig)
		this.sock = sock

		sock.ev.on('creds.update', () => {
			if (generation !== this.generation) return
			void saveCreds().catch(error => this.logger.warn({ err: error }, 'failed to save creds'))
		})

		sock.ev.on('connection.update', update => {
			if (generation !== this.generation) return
			if (update.qr) {
				this.qr = update.qr
				this.pairingCode = undefined
				this.logger.info('Scan this QR with WhatsApp > Linked devices (or POST /api/session/pair)')
				qrcode.generate(update.qr, { small: true })
			}
			if (update.connection === 'connecting') {
				this.connection = 'connecting'
			}
			if (update.connection === 'open') {
				this.connection = 'open'
				this.reconnectAttempt = 0
				this.qr = undefined
				this.pairingCode = undefined
				this.lastDisconnect = undefined
				this.contactBook.setSelfJids([sock.user?.id, sock.user?.lid])
				this.logger.info({ me: sock.user?.id }, 'WhatsApp connected')
				void this.refreshPrivacySettings(true).catch(error => {
					this.logger.warn({ err: error }, 'failed to fetch privacy settings')
				})
			}
			if (update.connection === 'close') {
				const statusCode = (
					update.lastDisconnect?.error as
						| { output?: { statusCode?: number }; message?: string }
						| undefined
				)?.output?.statusCode
				const message = update.lastDisconnect?.error?.message
				void this.handleClose(generation, statusCode, message)
			}
		})

		sock.ev.on('contacts.upsert', contacts => {
			if (generation !== this.generation) return
			// app-state ContactAction updates are the phone's address book.
			for (const contact of contacts) this.contactBook.upsert(contact, { saved: true })
		})
		sock.ev.on('contacts.update', updates => {
			if (generation !== this.generation) return
			for (const update of updates) {
				if (update?.id) this.contactBook.upsert(update)
			}
		})
		sock.ev.on('lid-mapping.update', mapping => {
			if (generation !== this.generation) return
			this.contactBook.applyLidMapping(mapping)
		})
		sock.ev.on('messaging-history.set', data => {
			if (generation !== this.generation) return
			this.contactBook.ingestHistory({
				contacts: data.contacts,
				lidPnMappings: data.lidPnMappings
			})
			if (data.chats?.length) this.contactBook.ingestChats(data.chats)
		})
		sock.ev.on('chats.upsert', chats => {
			if (generation !== this.generation) return
			this.contactBook.ingestChats(chats)
		})
		sock.ev.on('messages.upsert', event => {
			if (generation !== this.generation) return
			this.contactBook.ingestMessages(event.messages)
			this.statusStore.ingestMessages(event.messages, {
				selfJids: [sock.user?.id, sock.user?.lid].filter(
					(jid): jid is string => Boolean(jid)
				),
				source: 'sync'
			})
		})
		sock.ev.on('settings.update', update => {
			if (generation !== this.generation) return
			if (update.setting === 'statusPrivacy') {
				this.privacy.action = sanitizePrivacyAction(update.value)
				this.logger.info(
					{ mode: this.privacy.action.mode },
					'status privacy setting synced'
				)
				void this.savePrivacy()
			}
		})
	}

	private async handleClose(
		generation: number,
		statusCode: number | undefined,
		message: string | undefined
	): Promise<void> {
		if (generation !== this.generation || this.stopped) return
		this.qr = undefined
		this.pairingCode = undefined
		const loggedOut = statusCode === DisconnectReason.loggedOut
		const replaced = statusCode === DisconnectReason.connectionReplaced
		this.lastDisconnect = { statusCode, message, reconnect: !loggedOut && !replaced }

		if (loggedOut) {
			this.connection = 'logged_out'
			this.logger.warn({ statusCode, message }, 'WhatsApp logged out')
			return
		}
		if (replaced) {
			this.connection = 'close'
			this.logger.error(
				{ statusCode, message },
				'WhatsApp session replaced by another client; not reconnecting'
			)
			return
		}

		this.connection = 'close'
		this.logger.warn({ statusCode, message }, 'WhatsApp connection closed; reconnecting')
		const delay = Math.min(30_000, 1_000 * 2 ** this.reconnectAttempt)
		this.reconnectAttempt += 1
		this.reconnectTimer = setTimeout(() => {
			this.reconnectTimer = undefined
			void this.connect().catch(error => {
				this.logger.error({ err: error }, 'reconnect failed')
			})
		}, delay)
		this.reconnectTimer.unref?.()
	}

	/** Close the current socket (if any) and open a new one. For fresh QR after logout. */
	async reconnectFresh(): Promise<void> {
		if (this.connection === 'open') {
			throw conflict('already_connected', 'WhatsApp is already connected. Log out first.')
		}
		await this.initialize()
		this.stopped = false
		this.reconnectAttempt = 0
		if (this.reconnectTimer) {
			clearTimeout(this.reconnectTimer)
			this.reconnectTimer = undefined
		}
		const old = this.sock
		this.sock = undefined
		if (old) {
			try {
				old.end(undefined)
			} catch {
				// socket may already be closed
			}
		}
		await this.connect()
	}

	private requireOpenSocket(): WASocket {
		if (!this.sock || this.connection !== 'open' || !this.sock.user?.id) {
			throw notConnected()
		}
		return this.sock
	}

	/** The socket while it exists (even mid-connect), for QR/pairing operations. */
	private requireSocket(): WASocket {
		if (!this.sock) {
			throw new ApiError(
				409,
				'session_not_ready',
				'No socket is running. POST /api/session/connect to start a new pairing session.'
			)
		}
		return this.sock
	}

	async requestPairingCode(phoneNumber: string): Promise<string> {
		const sock = this.requireSocket()
		if (sock.authState?.creds?.registered || this.connection === 'open') {
			throw badRequest('already_registered', 'This session is already paired.')
		}
		const digits = phoneNumber.replace(/\D/g, '')
		if (digits.length < 7 || digits.length > 15) {
			throw badRequest(
				'invalid_phone_number',
				'phoneNumber must include the country code and contain 7-15 digits.'
			)
		}
		const code = await sock.requestPairingCode(digits)
		this.pairingCode = code
		this.logger.info({ code }, 'pairing code issued')
		return code
	}

	async logout(): Promise<void> {
		const sock = this.requireSocket()
		try {
			await sock.logout()
		} finally {
			this.connection = 'logged_out'
			this.qr = undefined
			this.pairingCode = undefined
			this.generation += 1
			this.sock = undefined
			await fs.rm(this.config.authDir, { recursive: true, force: true }).catch(error => {
				this.logger.warn({ err: error }, 'failed to remove auth directory after logout')
			})
		}
	}

	async refreshPrivacySettings(force = true): Promise<Record<string, string>> {
		const sock = this.requireSocket()
		const settings = await sock.fetchPrivacySettings(force)
		this.privacy.settings = { ...(settings ?? {}) }
		await this.savePrivacy()
		return this.privacy.settings
	}

	/** Re-fetch app state (address book + settings) and the privacy query. */
	async resyncContactsAndPrivacy(): Promise<void> {
		const sock = this.requireSocket()
		await sock.resyncAppState(
			['critical_block', 'critical_unblock_low', 'regular_high', 'regular_low', 'regular'],
			false
		)
		await this.refreshPrivacySettings(true)
	}

	getPrivacySnapshot(): StatusPrivacyState & { synced: boolean } {
		const synced = this.privacy.action?.mode !== undefined && this.privacy.action?.mode !== null
		return {
			...(this.privacy.action ? { action: this.privacy.action } : {}),
			...(this.privacy.settings ? { settings: this.privacy.settings } : {}),
			synced
		}
	}

	previewAudience(
		mode: AudienceModeOption | 'manual',
		manualRecipients?: string[]
	): AudienceResolution {
		const selfJids = [this.sock?.user?.id, this.sock?.user?.lid].filter(Boolean) as string[]
		const mappings = this.contactBook.mappings()
		return resolveAudience({
			mode,
			manualRecipients,
			context: {
				contacts: this.contactBook.all(),
				privacyAction: this.privacy.action,
				privacySettings: this.privacy.settings,
				selfJids,
				lidToPn: mappings.lidToPn,
				pnToLid: mappings.pnToLid
			}
		})
	}

	async publishStatus(input: {
		audienceMode: StatusAudienceRequest
		manualRecipients?: string[]
		content: AnyRegularMessageContent
		options?: StatusSendOptions
	}): Promise<PublishStatusResult> {
		const sock = this.requireOpenSocket()
		return publishStatus({
			sock,
			contactBook: this.contactBook,
			privacy: this.privacy,
			audienceMode: input.audienceMode,
			manualRecipients: input.manualRecipients,
			content: input.content,
			options: input.options,
			mediaUploadTimeoutMs: this.config.mediaUploadTimeoutMs,
			logger: this.logger,
			onSent: message => {
				this.rememberMessage(message)
				this.statusStore.ingestMessage(message, { source: 'api' })
			}
		})
	}

	/** Profile details for the linked account: number, name, picture, about. */
	async getProfileInfo(): Promise<SessionProfileInfo> {
		const sock = this.requireOpenSocket()
		const me = sock.user
		const jid = me?.id ?? null
		const lid = me?.lid ?? null
		const ownPn =
			jid && isPnJid(jid)
				? jid
				: me?.phoneNumber && isPnJid(me.phoneNumber)
					? me.phoneNumber
					: null
		const phoneNumber = ownPn ? jidUser(ownPn) ?? null : null

		let profilePictureUrl: string | null = null
		let profilePicturePreviewUrl: string | null = null
		const pictureJids = [jid, lid].filter((value): value is string => Boolean(value))
		for (const candidate of pictureJids) {
			if (!profilePictureUrl) {
				try {
					profilePictureUrl =
						(await sock.profilePictureUrl(candidate, 'image', 10_000)) ?? null
				} catch (error) {
					this.logger.debug({ err: error, jid: candidate }, 'own profile picture unavailable')
				}
			}
			if (!profilePicturePreviewUrl) {
				try {
					profilePicturePreviewUrl =
						(await sock.profilePictureUrl(candidate, 'preview', 10_000)) ?? null
				} catch (error) {
					this.logger.debug(
						{ err: error, jid: candidate },
						'own profile picture preview unavailable'
					)
				}
			}
			if (profilePictureUrl && profilePicturePreviewUrl) break
		}

		let about: string | null = null
		let aboutSetAt: string | null = null
		if (jid) {
			try {
				const results = await sock.fetchStatus(jid)
				const first = results?.[0] as { status?: unknown } | undefined
				const status = first?.status
				if (typeof status === 'string') {
					about = status
				} else if (status && typeof status === 'object') {
					const value = status as { status?: unknown; setAt?: unknown }
					if (typeof value.status === 'string') about = value.status
					if (value.setAt instanceof Date && value.setAt.getTime() > 0) {
						aboutSetAt = value.setAt.toISOString()
					} else if (typeof value.setAt === 'string' && value.setAt) {
						aboutSetAt = value.setAt
					}
				}
			} catch (error) {
				this.logger.debug({ err: error }, 'own about text unavailable')
			}
		}

		return {
			jid,
			lid,
			phoneNumber,
			name: me?.name ?? null,
			profilePictureUrl,
			profilePicturePreviewUrl,
			about,
			aboutSetAt
		}
	}

	/** Active own Status updates (last 24h) collected from publishes and sync. */
	listOwnStatuses(): StoredStatus[] {
		return this.statusStore.listOwn()
	}

	/** Every active Status update this session observed (own + contacts). */
	listAllStatuses(): StoredStatus[] {
		return this.statusStore.list()
	}

	/** Delete/revoke one of our own active Status updates. */
	async deleteOwnStatus(statusId: string): Promise<{ id: string }> {
		const sock = this.requireOpenSocket()
		const status = this.statusStore.get(statusId)
		if (!status) {
			throw notFound('status_not_found', `No active Status with id "${statusId}".`)
		}
		if (!status.fromMe) {
			throw badRequest('not_own_status', 'Only Status updates published by this account can be deleted.')
		}
		const key: WAMessageKey = {
			remoteJid: STORIES_JID,
			fromMe: true,
			id: status.id,
			...(status.key.participant ? { participant: status.key.participant } : {})
		}
		// Revokes should be encrypted to the current Status audience.
		let statusJidList: string[] | undefined
		try {
			const contacts = this.contactBook.all()
			const mappings = this.contactBook.mappings()
			const audience = resolveAudience({
				mode: 'privacy',
				context: {
					contacts,
					privacyAction: this.privacy.action,
					privacySettings: this.privacy.settings,
					selfJids: [sock.user?.id, sock.user?.lid].filter(
						(jid): jid is string => Boolean(jid)
					),
					lidToPn: mappings.lidToPn,
					pnToLid: mappings.pnToLid
				}
			})
			statusJidList = await resolveStatusJidList(
				sock,
				audience.recipients,
				mappings.pnToLid
			)
		} catch (error) {
			this.logger.debug(
				{ err: error, statusId },
				'could not resolve Status audience for revoke; sending without statusJidList'
			)
		}
		await sock.sendMessage(
			STORIES_JID,
			{ delete: key },
			{
				broadcast: true,
				...(statusJidList?.length ? { statusJidList } : {})
			}
		)
		this.statusStore.remove(statusId)
		this.logger.info({ statusId }, 'status revoked')
		return { id: statusId }
	}

	getState(): SessionState {
		const counts = this.contactBook.counts()
		const privacySynced =
			this.privacy.action?.mode !== undefined && this.privacy.action?.mode !== null
		const user = this.sock?.user
		return {
			connection: this.connection,
			registered: Boolean(this.sock?.authState?.creds?.registered),
			me: user
				? {
						...(user.id ? { id: user.id } : {}),
						...(user.name ? { name: user.name } : {}),
						...(user.lid ? { lid: user.lid } : {})
					}
				: null,
			hasQr: Boolean(this.qr),
			hasPairingCode: Boolean(this.pairingCode),
			lastDisconnect: this.lastDisconnect ?? null,
			contacts: counts,
			privacy: {
				statusPrivacySynced: privacySynced,
				action: this.privacy.action ?? null,
				settings: this.privacy.settings ?? null
			}
		}
	}
}

export { toUserJid }
