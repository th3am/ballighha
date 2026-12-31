import 'dotenv/config.js'
import { pathToFileURL } from 'node:url'
import pino from 'pino'
import { loadConfig } from './config.js'
import { createApp } from './server.js'
import { SessionManager } from './sessions.js'

export * from './audience.js'
export * from './client.js'
export * from './config.js'
export * from './contacts.js'
export * from './errors.js'
export * from './jid.js'
export * from './sessions.js'
export * from './status.js'

export async function main(): Promise<void> {
	const config = loadConfig()
	const logger = pino({ level: config.logLevel, name: 'whatsapp-story-api' })
	const manager = new SessionManager(config, logger)
	const app = createApp(manager, config, logger)

	const server = app.listen(config.port, config.host, () => {
		logger.info(
			{ url: `http://${config.host}:${config.port}` },
			'whatsapp-story-api listening'
		)
	})

	let closing = false
	const shutdown = async (signal: string): Promise<void> => {
		if (closing) return
		closing = true
		logger.info({ signal }, 'shutting down')
		server.close()
		await manager.stopAll()
		process.exit(0)
	}
	process.on('SIGINT', () => void shutdown('SIGINT'))
	process.on('SIGTERM', () => void shutdown('SIGTERM'))

	await manager.init()
}

const entry = process.argv[1] ? pathToFileURL(process.argv[1]).href : ''
const pm2Entry = process.env.pm_exec_path ? pathToFileURL(process.env.pm_exec_path).href : ''
if (import.meta.url === entry || import.meta.url === pm2Entry) {
	main().catch(error => {
		console.error(error)
		process.exit(1)
	})
}
