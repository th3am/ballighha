import path from 'node:path'
import type { AudienceModeOption } from './audience.js'

export interface AppConfig {
	port: number
	host: string
	authDir: string
	dataDir: string
	/** Root folder for non-default sessions: <sessionsDir>/<id>/auth + /data. */
	sessionsDir: string
	maxSessions: number
	apiKey?: string
	defaultAudience: AudienceModeOption
	logLevel: string
	jsonLimit: string
	maxMediaBytes: number
	mediaUploadTimeoutMs: number
	autoStartWhatsApp: boolean
}

function intFromEnv(value: string | undefined, fallback: number, name: string): number {
	if (value === undefined || value.trim() === '') return fallback
	const parsed = Number(value)
	if (!Number.isInteger(parsed) || parsed <= 0) {
		throw new Error(`${name} must be a positive integer (got ${JSON.stringify(value)})`)
	}
	return parsed
}

function audienceFromEnv(value: string | undefined): AudienceModeOption {
	if (!value) return 'privacy'
	const normalized = value.trim().toLowerCase()
	if (normalized === 'privacy' || normalized === 'contacts' || normalized === 'all-known') {
		return normalized
	}
	throw new Error(
		`DEFAULT_STATUS_AUDIENCE must be one of: privacy, contacts, all-known (got ${JSON.stringify(value)})`
	)
}

export function loadConfig(env: NodeJS.ProcessEnv = process.env): AppConfig {
	return {
		port: intFromEnv(env.PORT, 3000, 'PORT'),
		host: env.HOST?.trim() || '127.0.0.1',
		authDir: path.resolve(env.AUTH_DIR?.trim() || './auth'),
		dataDir: path.resolve(env.DATA_DIR?.trim() || './data'),
		sessionsDir: path.resolve(env.SESSIONS_DIR?.trim() || './sessions'),
		maxSessions: intFromEnv(env.MAX_SESSIONS, 20, 'MAX_SESSIONS'),
		apiKey: env.API_KEY?.trim() || undefined,
		defaultAudience: audienceFromEnv(env.DEFAULT_STATUS_AUDIENCE),
		logLevel: env.LOG_LEVEL?.trim() || 'info',
		jsonLimit: env.JSON_LIMIT?.trim() || '32mb',
		maxMediaBytes: intFromEnv(env.MAX_MEDIA_BYTES, 64 * 1024 * 1024, 'MAX_MEDIA_BYTES'),
		mediaUploadTimeoutMs: intFromEnv(
			env.MEDIA_UPLOAD_TIMEOUT_MS,
			120_000,
			'MEDIA_UPLOAD_TIMEOUT_MS'
		),
		autoStartWhatsApp: env.WHATSAPP_AUTO_START?.trim().toLowerCase() !== 'false'
	}
}
