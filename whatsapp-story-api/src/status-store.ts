import { promises as fs } from 'node:fs'
import path from 'node:path'
import { normalizeMessageContent, proto, STORIES_JID, type WAMessage } from 'baileys'
import type { Logger } from 'pino'
import { toUserJid } from './jid.js'

export const STATUS_TTL_SECONDS = 24 * 60 * 60

export type StoredStatusType = 'text' | 'image' | 'video' | 'audio' | 'unknown'

export interface StoredStatusMedia {
	mimetype?: string
	fileLength?: number
	width?: number
	height?: number
	seconds?: number
	url?: string
	directPath?: string
	thumbnailBase64?: string
	ptt?: boolean
	ptv?: boolean
}

export interface StoredStatus {
	id: string
	/** Unix seconds, as reported by WhatsApp (or local clock for API sends). */
	timestamp: number
	/** Unix seconds; timestamp + 24h. */
	expiresAt: number
	type: StoredStatusType
	text?: string
	caption?: string
	backgroundColor?: string
	font?: number
	media?: StoredStatusMedia
	statusKind?: string
	source: 'api' | 'sync'
	fromMe: boolean
	/** Sender JID of a contact's Status (participant). */
	sender?: string
	/** Push name of the sender, when supplied by WhatsApp. */
	senderName?: string
	key: {
		id: string
		remoteJid: string
		participant?: string
	}
}

interface StatusFile {
	version: 1
	statuses: StoredStatus[]
}

const SAVE_DEBOUNCE_MS = 400

function toNumberish(value: unknown): number | undefined {
	if (typeof value === 'number' && Number.isFinite(value)) return value
	if (value && typeof value === 'object') {
		const converter = value as { toNumber?: () => number }
		if (typeof converter.toNumber === 'function') {
			try {
				const converted = converter.toNumber()
				if (Number.isFinite(converted)) return converted
			} catch {
				return undefined
			}
		}
	}
	const parsed = Number(value)
	return Number.isFinite(parsed) ? parsed : undefined
}

function bytesToBase64(value: unknown): string | undefined {
	if (Buffer.isBuffer(value)) return value.toString('base64')
	if (value instanceof Uint8Array) return Buffer.from(value).toString('base64')
	if (typeof value === 'string' && value) return value
	return undefined
}

function argbToHex(value: unknown): string | undefined {
	const argb = toNumberish(value)
	if (argb === undefined) return undefined
	return `#${(argb & 0xffffff).toString(16).padStart(6, '0')}`
}

/**
 * Persists the active Status updates this account published, including the
 * ones posted from the phone and delivered to this linked session.
 * Entries older than 24 hours are dropped.
 */
export class StatusStore {
	private readonly filePath: string
	private statuses = new Map<string, StoredStatus>()
	private timer: NodeJS.Timeout | undefined
	private dirty = false
	private saving: Promise<void> = Promise.resolve()

	constructor(
		private readonly dataDir: string,
		private readonly logger: Logger
	) {
		this.filePath = path.join(dataDir, 'statuses.json')
	}

	async load(): Promise<void> {
		try {
			const raw = await fs.readFile(this.filePath, 'utf8')
			const parsed = JSON.parse(raw) as Partial<StatusFile>
			this.statuses = new Map()
			for (const status of Array.isArray(parsed.statuses) ? parsed.statuses : []) {
				if (!status?.id || typeof status.id !== 'string') continue
				if (typeof status.fromMe !== 'boolean') status.fromMe = true
				this.statuses.set(status.id, status)
			}
			const removed = this.pruneExpired()
			if (removed) this.changed()
		} catch (error) {
			const code = (error as NodeJS.ErrnoException).code
			if (code !== 'ENOENT') {
				this.logger.warn({ err: error }, 'status store unreadable; starting empty')
			}
			this.statuses = new Map()
		}
	}

	private pruneExpired(nowSeconds = Math.floor(Date.now() / 1000)): boolean {
		let changed = false
		for (const [id, status] of this.statuses) {
			if (!Number.isFinite(status.expiresAt) || status.expiresAt <= nowSeconds) {
				this.statuses.delete(id)
				changed = true
			}
		}
		return changed
	}

	private matchesSelf(
		message: WAMessage,
		selfJids: string[] | undefined
	): boolean {
		const key = message.key
		if (!key) return false
		if (key.fromMe === true) return true
		const self = new Set(
			(selfJids ?? [])
				.map(jid => toUserJid(jid))
				.filter((jid): jid is string => Boolean(jid))
		)
		const participant = toUserJid(key.participant)
		const participantAlt = toUserJid(key.participantAlt)
		return Boolean(
			(participant && self.has(participant)) ||
				(participantAlt && self.has(participantAlt))
		)
	}

	private extractContent(message: WAMessage): {
		type: StoredStatusType
		text?: string
		caption?: string
		backgroundColor?: string
		font?: number
		media?: StoredStatusMedia
	} | undefined {
		const normalized = normalizeMessageContent(message.message)
		if (!normalized) return undefined

		const extended = normalized.extendedTextMessage
		if (extended && typeof extended.text === 'string') {
			return {
				type: 'text',
				text: extended.text,
				...(argbToHex(extended.backgroundArgb) !== undefined
					? { backgroundColor: argbToHex(extended.backgroundArgb) }
					: {}),
				...(toNumberish(extended.font) !== undefined
					? { font: toNumberish(extended.font) }
					: {})
			}
		}

		const image = normalized.imageMessage
		if (image) {
			return {
				type: 'image',
				...(image.caption ? { caption: image.caption } : {}),
				media: {
					...(image.mimetype ? { mimetype: image.mimetype } : {}),
					...(toNumberish(image.fileLength) !== undefined
						? { fileLength: toNumberish(image.fileLength) }
						: {}),
					...(toNumberish(image.width) !== undefined
						? { width: toNumberish(image.width) }
						: {}),
					...(toNumberish(image.height) !== undefined
						? { height: toNumberish(image.height) }
						: {}),
					...(image.url ? { url: image.url } : {}),
					...(image.directPath ? { directPath: image.directPath } : {}),
					...(bytesToBase64(image.jpegThumbnail) !== undefined
						? { thumbnailBase64: bytesToBase64(image.jpegThumbnail) }
						: {})
				}
			}
		}

		const video = normalized.videoMessage ?? normalized.ptvMessage
		if (video) {
			return {
				type: 'video',
				...(video.caption ? { caption: video.caption } : {}),
				media: {
					...(video.mimetype ? { mimetype: video.mimetype } : {}),
					...(toNumberish(video.fileLength) !== undefined
						? { fileLength: toNumberish(video.fileLength) }
						: {}),
					...(toNumberish(video.width) !== undefined
						? { width: toNumberish(video.width) }
						: {}),
					...(toNumberish(video.height) !== undefined
						? { height: toNumberish(video.height) }
						: {}),
					...(toNumberish(video.seconds) !== undefined
						? { seconds: toNumberish(video.seconds) }
						: {}),
					...(video.url ? { url: video.url } : {}),
					...(video.directPath ? { directPath: video.directPath } : {}),
					...(bytesToBase64(video.jpegThumbnail) !== undefined
						? { thumbnailBase64: bytesToBase64(video.jpegThumbnail) }
						: {}),
					...(normalized.ptvMessage ? { ptv: true } : {})
				}
			}
		}

		const audio = normalized.audioMessage
		if (audio) {
			return {
				type: 'audio',
				media: {
					...(audio.mimetype ? { mimetype: audio.mimetype } : {}),
					...(toNumberish(audio.fileLength) !== undefined
						? { fileLength: toNumberish(audio.fileLength) }
						: {}),
					...(toNumberish(audio.seconds) !== undefined
						? { seconds: toNumberish(audio.seconds) }
						: {}),
					...(audio.url ? { url: audio.url } : {}),
					...(audio.directPath ? { directPath: audio.directPath } : {}),
					...(audio.ptt !== undefined ? { ptt: Boolean(audio.ptt) } : {})
				}
			}
		}

		return { type: 'unknown' }
	}

	ingestMessages(
		messages: WAMessage[],
		options: { selfJids?: string[]; source: 'api' | 'sync' }
	): void {
		for (const message of messages) {
			this.ingestMessage(message, options)
		}
	}

	ingestMessage(
		message: WAMessage,
		options: { selfJids?: string[]; source: 'api' | 'sync' }
	): void {
		const key = message.key
		if (!key || key.remoteJid !== STORIES_JID) return

		const normalized = normalizeMessageContent(message.message)
		const revoke = normalized?.protocolMessage
		if (revoke && revoke.type === proto.Message.ProtocolMessage.Type.REVOKE) {
			const targetId = revoke.key?.id
			if (targetId && this.statuses.delete(targetId)) this.changed()
			return
		}
		if (normalized?.reactionMessage || normalized?.encReactionMessage) return

		const fromMe = this.matchesSelf(message, options.selfJids)
		const content = this.extractContent(message)
		if (!content) return

		const now = Math.floor(Date.now() / 1000)
		const timestamp = toNumberish(message.messageTimestamp) ?? now
		const expiresAt = timestamp + STATUS_TTL_SECONDS
		if (expiresAt <= now) return

		const id = key.id
		if (!id) return
		const existing = this.statuses.get(id)
		if (existing && content.type === 'unknown') {
			return
		}

		const record: StoredStatus = {
			id,
			timestamp,
			expiresAt,
			type: content.type,
			...(content.text !== undefined ? { text: content.text } : {}),
			...(content.caption !== undefined ? { caption: content.caption } : {}),
			...(content.backgroundColor !== undefined
				? { backgroundColor: content.backgroundColor }
				: {}),
			...(content.font !== undefined ? { font: content.font } : {}),
			...(content.media ? { media: content.media } : {}),
			...(message.statusKind ? { statusKind: message.statusKind } : {}),
			source: existing?.source ?? options.source,
			fromMe: existing?.fromMe ?? fromMe,
			...(key.participant
				? { sender: key.participant }
				: existing?.sender
					? { sender: existing.sender }
					: {}),
			...(message.pushName
				? { senderName: message.pushName }
				: existing?.senderName
					? { senderName: existing.senderName }
					: {}),
			key: {
				id,
				remoteJid: key.remoteJid,
				...(key.participant ? { participant: key.participant } : {})
			}
		}
		this.statuses.set(id, record)
		this.changed()
	}

	list(): StoredStatus[] {
		const pruned = this.pruneExpired()
		if (pruned) this.changed()
		return [...this.statuses.values()].sort((a, b) => {
			if (b.timestamp !== a.timestamp) return b.timestamp - a.timestamp
			return b.id.localeCompare(a.id)
		})
	}

	/** Only the Status updates this account published. */
	listOwn(): StoredStatus[] {
		return this.list().filter(status => status.fromMe)
	}

	get(id: string): StoredStatus | undefined {
		this.pruneExpired()
		return this.statuses.get(id)
	}

	remove(id: string): boolean {
		const removed = this.statuses.delete(id)
		if (removed) this.changed()
		return removed
	}

	private changed(): void {
		this.dirty = true
		if (this.timer) return
		this.timer = setTimeout(() => {
			this.timer = undefined
			void this.persist()
		}, SAVE_DEBOUNCE_MS)
		this.timer.unref?.()
	}

	private persist(): Promise<void> {
		if (!this.dirty) return this.saving
		this.dirty = false
		const snapshot = JSON.stringify({
			version: 1,
			statuses: [...this.statuses.values()]
		} satisfies StatusFile)
		this.saving = this.saving
			.then(async () => {
				await fs.mkdir(this.dataDir, { recursive: true })
				const tmp = `${this.filePath}.${process.pid}.tmp`
				await fs.writeFile(tmp, snapshot, 'utf8')
				await fs.rename(tmp, this.filePath)
			})
			.catch(error => {
				this.dirty = true
				this.logger.warn({ err: error }, 'failed to save status store')
			})
		return this.saving
	}

	async flush(): Promise<void> {
		if (this.timer) {
			clearTimeout(this.timer)
			this.timer = undefined
		}
		await this.persist()
	}
}
