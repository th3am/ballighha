import assert from 'node:assert/strict'
import { once } from 'node:events'
import { test } from 'node:test'
import type { AddressInfo } from 'node:net'
import pino from 'pino'
import { loadConfig } from '../src/config.js'
import { createApp } from '../src/server.js'
import type { SessionManager } from '../src/sessions.js'
import type { WhatsAppClient } from '../src/client.js'

test('voice route supplies a background by default and accepts a custom color', async () => {
	const calls: Array<{ content: Record<string, unknown>; options: Record<string, unknown> }> = []
	const client = {
		publishStatus: async (params: { content: Record<string, unknown>; options: Record<string, unknown> }) => {
			calls.push({ content: params.content, options: params.options })
			return { messageId: 'VOICE1' }
		}
	} as unknown as WhatsAppClient
	const manager = { get: () => client } as unknown as SessionManager
	const app = createApp(manager, loadConfig({}), pino({ level: 'silent' }))
	const server = app.listen(0, '127.0.0.1')

	try {
		await once(server, 'listening')
		const base = 'http://127.0.0.1:' + (server.address() as AddressInfo).port
		const audio = { base64: Buffer.from('ogg').toString('base64') }
		for (const [body, color] of [
			[{ audio, mimetype: 'audio/ogg; codecs=opus' }, '#1B4332'],
			[{ audio, mimetype: 'audio/ogg; codecs=opus', backgroundColor: '#123456' }, '#123456']
		] as const) {
			const response = await fetch(base + '/api/sessions/work/status/voice', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify(body)
			})
			assert.equal(response.status, 201)
			assert.equal(calls.at(-1)?.content.ptt, true)
			assert.equal(calls.at(-1)?.options.backgroundColor, color)
		}
		const unsupported = await fetch(base + '/api/sessions/work/status/audio', {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify({ audio, ptt: false })
		})
		assert.equal(unsupported.status, 400)
	} finally {
		await new Promise<void>((resolve, reject) => server.close(error => error ? reject(error) : resolve()))
	}
})
