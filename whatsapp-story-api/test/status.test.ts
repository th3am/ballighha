import assert from 'node:assert/strict'
import { test } from 'node:test'
import type { WASocket } from 'baileys'
import type { ContactBook } from '../src/contacts.js'
import { ApiError } from '../src/errors.js'
import { publishStatus, resolveStatusJidList } from '../src/status.js'

function fakeSocket(options: {
	meId?: string
	meLid?: string
	mappings?: Record<string, string>
}): WASocket {
	return {
		user: {
			id: options.meId ?? '11111:1@s.whatsapp.net',
			...(options.meLid ? { lid: options.meLid } : {})
		},
		signalRepository: {
			lidMapping: {
				getLIDsForPNs: async (pns: string[]) =>
					pns
						.map(pn => {
							const lid = options.mappings?.[pn]
							return lid ? { pn, lid } : null
						})
						.filter(Boolean)
			}
		}
	} as unknown as WASocket
}

test('LID-migrated accounts get LID recipients plus the sender LID', async () => {
	const sock = fakeSocket({
		meLid: '88888:1@lid',
		mappings: {
			'12345@s.whatsapp.net': '54321@lid',
			'77777@s.whatsapp.net': '77777@lid'
		}
	})
	const result = await resolveStatusJidList(sock, [
		'12345@s.whatsapp.net',
		'77777@s.whatsapp.net',
		'22222@lid'
	])
	assert.deepEqual(new Set(result), new Set(['54321@lid', '77777@lid', '22222@lid', '88888@lid']))
})

test('PN and its LID dedupe to one recipient', async () => {
	const sock = fakeSocket({
		meLid: '88888@lid',
		mappings: { '99999@s.whatsapp.net': '77777@lid' }
	})
	const result = await resolveStatusJidList(sock, [
		'99999@s.whatsapp.net',
		'77777@lid'
	])
	assert.deepEqual(new Set(result), new Set(['77777@lid', '88888@lid']))
	assert.equal(result.length, 2)
})

test('local contact mappings are used without a remote lookup', async () => {
	const sock = fakeSocket({ meLid: '88888@lid' })
	const result = await resolveStatusJidList(sock, ['12345@s.whatsapp.net'], {
		'12345@s.whatsapp.net': '54321@lid'
	})
	assert.deepEqual(new Set(result), new Set(['54321@lid', '88888@lid']))
})

test('unresolvable PN recipients fail instead of sending mixed addressing', async () => {
	const sock = fakeSocket({ meLid: '88888@lid' })
	await assert.rejects(
		() => resolveStatusJidList(sock, ['12345@s.whatsapp.net']),
		(error: unknown) => {
			assert.ok(error instanceof ApiError)
			assert.equal(error.code, 'unresolved_status_recipients')
			return true
		}
	)
})

test('legacy PN-only accounts keep PN recipients unchanged', async () => {
	const sock = fakeSocket({})
	const result = await resolveStatusJidList(sock, [
		'12345@s.whatsapp.net',
		'12345@s.whatsapp.net'
	])
	assert.deepEqual(result, ['12345@s.whatsapp.net'])
})

test('publishing forwards the synced privacy mode to the patched Baileys sendMessage', async () => {
	const contacts = [
		{ id: '11111@s.whatsapp.net', name: 'Alice', saved: true },
		{ id: '22222@s.whatsapp.net', name: 'Bob', saved: true }
	]
	const contactBook = {
		setSelfJids: () => {},
		all: () => contacts,
		mappings: () => ({ lidToPn: {}, pnToLid: {} })
	} as unknown as ContactBook

	for (const [mode, userJid, expectedSetting, expectedRecipients] of [
		[2, [], 'contacts', ['11111@s.whatsapp.net', '22222@s.whatsapp.net']],
		[0, ['11111@s.whatsapp.net'], 'allowlist', ['11111@s.whatsapp.net']],
		[1, ['22222@s.whatsapp.net'], 'denylist', ['11111@s.whatsapp.net']]
	] as const) {
		let options: Parameters<WASocket['sendMessage']>[2]
		const sock = {
			user: { id: '99999@s.whatsapp.net' },
			sendMessage: async (_jid: string, _content: unknown, sentOptions: typeof options) => {
				options = sentOptions
				return { key: { id: 'STATUS1', remoteJid: 'status@broadcast', fromMe: true } }
			}
		} as unknown as WASocket
		const result = await publishStatus({
			sock,
			contactBook,
			privacy: { action: { mode, userJid: [...userJid] } },
			audienceMode: 'privacy',
			content: { text: 'Hello' }
		})
		assert.equal(options?.statusSetting, expectedSetting)
		assert.deepEqual(options?.statusJidList, expectedRecipients)
		assert.equal(result.audience.statusSetting, expectedSetting)
	}
})
