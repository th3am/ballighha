import { randomBytes } from 'node:crypto'
import { promises as fs } from 'node:fs'
import path from 'node:path'
import type { Logger } from 'pino'
import { WhatsAppClient, type ConnectionState, type SessionState } from './client.js'
import type { AppConfig } from './config.js'
import { ApiError, badRequest, conflict, notFound } from './errors.js'

export const DEFAULT_SESSION_ID = 'default'
const SESSION_ID_RE = /^[A-Za-z0-9][A-Za-z0-9_-]{0,39}$/

export function isValidSessionId(value: string): boolean {
	return SESSION_ID_RE.test(value)
}

export interface SessionDirectories {
	sessionDir?: string
	authDir: string
	dataDir: string
}

/** Where a session keeps credentials and data. Default keeps AUTH_DIR/DATA_DIR. */
export function sessionDirectories(
	config: Pick<AppConfig, 'authDir' | 'dataDir' | 'sessionsDir'>,
	sessionId: string
): SessionDirectories {
	if (sessionId === DEFAULT_SESSION_ID) {
		return { authDir: config.authDir, dataDir: config.dataDir }
	}
	const sessionDir = path.join(config.sessionsDir, sessionId)
	return {
		sessionDir,
		authDir: path.join(sessionDir, 'auth'),
		dataDir: path.join(sessionDir, 'data')
	}
}

export interface SessionSummary {
	id: string
	default: boolean
	connection: ConnectionState
	registered: boolean
	me: SessionState['me']
	hasQr: boolean
	hasPairingCode: boolean
	contacts: { total: number; saved: number }
	privacySynced: boolean
}

interface SessionEntry {
	id: string
	default: boolean
	client: WhatsAppClient
	sessionDir?: string
}

/**
 * Owns every WhatsApp session in the process. Each non-default session has its
 * own auth directory, contact book, privacy state, and Baileys socket.
 *
 * Non-default sessions live in <SESSIONS_DIR>/<id>/ with `session.json`,
 * `auth/` and `data/`. They are rediscovered on boot from `session.json`.
 */
export class SessionManager {
	private readonly sessions = new Map<string, SessionEntry>()
	private readonly entries: SessionEntry[] = []
	private readonly removing = new Set<string>()

	constructor(
		private readonly baseConfig: AppConfig,
		private readonly logger: Logger
	) {
		this.ensureEntry(DEFAULT_SESSION_ID)
	}

	private ensureEntry(sessionId: string): SessionEntry {
		const existing = this.sessions.get(sessionId)
		if (existing) return existing
		const dirs = sessionDirectories(this.baseConfig, sessionId)
		const clientConfig: AppConfig = {
			...this.baseConfig,
			authDir: dirs.authDir,
			dataDir: dirs.dataDir
		}
		const entry: SessionEntry = {
			id: sessionId,
			default: sessionId === DEFAULT_SESSION_ID,
			client: new WhatsAppClient(
				clientConfig,
				this.logger.child({ session: sessionId })
			),
			...(dirs.sessionDir ? { sessionDir: dirs.sessionDir } : {})
		}
		this.sessions.set(sessionId, entry)
		this.entries.push(entry)
		return entry
	}

	/** Register the default session, discover stored sessions, and start them. */
	async init(): Promise<void> {
		try {
			await fs.mkdir(this.baseConfig.sessionsDir, { recursive: true })
			const dirents = await fs.readdir(this.baseConfig.sessionsDir, {
				withFileTypes: true
			})
			for (const dirent of dirents) {
				if (!dirent.isDirectory() || !isValidSessionId(dirent.name)) continue
				if (dirent.name === DEFAULT_SESSION_ID) continue
				const metaPath = path.join(
					this.baseConfig.sessionsDir,
					dirent.name,
					'session.json'
				)
				const hasMeta = await fs
					.access(metaPath)
					.then(() => true)
					.catch(() => false)
				if (!hasMeta) continue
				this.ensureEntry(dirent.name)
			}
		} catch (error) {
			this.logger.warn({ err: error }, 'failed to scan sessions directory')
		}

		this.logger.info(
			{ sessions: [...this.sessions.keys()] },
			`${this.sessions.size} session(s) registered`
		)

		if (!this.baseConfig.autoStartWhatsApp) {
			this.logger.info(
				'WHATSAPP_AUTO_START=false: sessions are registered but no socket is open yet'
			)
			return
		}

		const results = await Promise.allSettled(
			this.entries.map(async entry => {
				try {
					await entry.client.start()
				} catch (error) {
					this.logger.error(
						{ err: error, session: entry.id },
						'failed to start WhatsApp session'
					)
					throw error
				}
			})
		)
		for (let index = 0; index < results.length; index += 1) {
			const result = results[index]
			if (result?.status === 'rejected') {
				this.logger.error(
					{ session: this.entries[index]?.id },
					'session start failure recorded'
				)
			}
		}
	}

	list(): SessionSummary[] {
		return [...this.sessions.values()]
			.sort((a, b) => {
				if (a.default !== b.default) return a.default ? -1 : 1
				return a.id.localeCompare(b.id)
			})
			.map(entry => this.summary(entry))
	}

	get(sessionId: string): WhatsAppClient {
		if (this.removing.has(sessionId)) throw conflict('session_removing', 'Session deletion is in progress.')
		const entry = this.sessions.get(sessionId)
		if (!entry) {
			throw notFound(
				'session_not_found',
				`No session named "${sessionId}". Create it with POST /api/sessions or list them with GET /api/sessions.`
			)
		}
		return entry.client
	}

	getDefault(): WhatsAppClient {
		return this.get(DEFAULT_SESSION_ID)
	}

	private getEntry(sessionId: string): SessionEntry {
		const entry = this.sessions.get(sessionId)
		if (!entry) {
			throw notFound('session_not_found', `No session named "${sessionId}".`)
		}
		return entry
	}

	private summary(entry: SessionEntry): SessionSummary {
		const state = entry.client.getState()
		return {
			id: entry.id,
			default: entry.default,
			connection: state.connection,
			registered: state.registered,
			me: state.me,
			hasQr: state.hasQr,
			hasPairingCode: state.hasPairingCode,
			contacts: state.contacts,
			privacySynced: state.privacy.statusPrivacySynced
		}
	}

	async createSession(requestedId?: string): Promise<SessionSummary> {
		const id = requestedId?.trim() || `session-${randomBytes(3).toString('hex')}`
		if (!isValidSessionId(id)) {
			throw badRequest(
				'invalid_session_id',
				'Session ids use 1-40 letters, digits, "-" or "_" and start with a letter or digit.'
			)
		}
		if (id === DEFAULT_SESSION_ID || this.sessions.has(id)) {
			throw conflict('session_exists', `Session "${id}" already exists.`)
		}
		if (this.sessions.size >= this.baseConfig.maxSessions) {
			throw conflict(
				'too_many_sessions',
				`Session limit reached (${this.baseConfig.maxSessions}). Remove a session or raise MAX_SESSIONS.`
			)
		}

		const dirs = sessionDirectories(this.baseConfig, id)
		if (!dirs.sessionDir) {
			throw new ApiError(500, 'invalid_session_path', 'Session directory was not derived.')
		}
		await fs.mkdir(dirs.authDir, { recursive: true })
		await fs.mkdir(dirs.dataDir, { recursive: true })
		await fs.writeFile(
			path.join(dirs.sessionDir, 'session.json'),
			JSON.stringify({ id, createdAt: new Date().toISOString() }, null, 2),
			'utf8'
		)

		const entry = this.ensureEntry(id)
		try {
			await entry.client.start()
		} catch (error) {
			this.sessions.delete(id)
			const index = this.entries.indexOf(entry)
			if (index >= 0) this.entries.splice(index, 1)
			await entry.client.stop().catch(() => undefined)
			await fs.rm(dirs.sessionDir, { recursive: true, force: true }).catch(() => undefined)
			throw error
		}

		this.logger.info({ session: id }, 'session created')
		return this.summary(entry)
	}

	async removeSession(sessionId: string): Promise<void> {
		if (sessionId === DEFAULT_SESSION_ID) {
			throw conflict(
				'cannot_remove_default',
				'The default session cannot be removed. Use POST /api/session/logout instead.'
			)
		}
		const entry = this.getEntry(sessionId)
		if (this.removing.has(sessionId)) throw conflict('session_removing', 'Session deletion is in progress.')
		this.removing.add(sessionId)
		try {
		try {
			if (entry.client.getState().connection === 'open') await entry.client.logout()
		} finally { await entry.client.stop() }
		if (entry.sessionDir) {
			if (path.resolve(entry.sessionDir) !== path.resolve(this.baseConfig.sessionsDir, sessionId)) {
				throw new ApiError(500, 'invalid_session_path', 'Refusing an unexpected session directory.')
			}
			try {
				await fs.rm(entry.sessionDir, { recursive: true, force: true })
			} catch (error) {
				this.logger.error(
					{ err: error, session: sessionId },
					'failed to remove session directory'
				)
				throw new ApiError(
					500,
					'session_cleanup_failed',
					`Session "${sessionId}" was stopped, but its directory could not be deleted.`
				)
			}
		}
		this.sessions.delete(sessionId)
		const index = this.entries.indexOf(entry)
		if (index >= 0) this.entries.splice(index, 1)
		this.logger.info({ session: sessionId }, 'session removed')
		} finally { this.removing.delete(sessionId) }
	}

	size(): number {
		return this.sessions.size
	}

	async stopAll(): Promise<void> {
		await Promise.allSettled(this.entries.map(entry => entry.client.stop()))
	}
}
