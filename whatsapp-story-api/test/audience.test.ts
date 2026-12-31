import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	normalizePrivacyMode,
	resolveAudience,
	type AudienceContact,
	type AudienceContext
} from '../src/audience.js'
import { ApiError } from '../src/errors.js'

const ALICE = '15550000001@s.whatsapp.net'
const BOB_PN = '15550000002@s.whatsapp.net'
const BOB_LID = '111@lid'
const CAROL = '15550000003@s.whatsapp.net'
const SELF = '15550000009@s.whatsapp.net'

function contacts(): AudienceContact[] {
	return [
		{ id: ALICE, name: 'Alice', saved: true },
		{ id: BOB_LID, lid: BOB_LID, phoneNumber: BOB_PN, name: 'Bob', saved: true },
		{ id: CAROL, notify: 'Carol', saved: false },
		{ id: '0@s.whatsapp.net', name: 'WhatsApp Business', saved: true },
		{ id: '123-456@g.us', name: 'A group', saved: true }
	]
}

function ctx(overrides: Partial<AudienceContext> = {}): AudienceContext {
	return {
		contacts: contacts(),
		selfJids: [SELF],
		...overrides
	}
}

function expectApiError(fn: () => unknown, code: string): ApiError {
	try {
		fn()
	} catch (error) {
		assert.ok(error instanceof ApiError, `expected ApiError, got ${String(error)}`)
		assert.equal(error.code, code)
		return error
	}
	assert.fail(`expected ApiError with code ${code}`)
}

test('contacts mode returns only saved 1:1 contacts, excluding self and groups', () => {
	const result = resolveAudience({ mode: 'contacts', context: ctx() })
	assert.equal(result.source, 'contacts')
	assert.deepEqual(result.recipients, [ALICE, BOB_LID])
	assert.equal(result.totalSaved, 2)
})

test('all-known includes unsaved 1:1 users and excludes self by identity', () => {
	const data = ctx({
		contacts: [
			...contacts(),
			{ id: '777@lid', phoneNumber: SELF, name: 'Me', saved: true }
		]
	})
	const result = resolveAudience({ mode: 'all-known', context: data })
	assert.equal(result.source, 'known')
	assert.deepEqual(result.recipients, [ALICE, BOB_LID, CAROL])
})

test('privacy mode CONTACTS maps to all saved contacts', () => {
	const result = resolveAudience({
		mode: 'privacy',
		context: ctx({ privacyAction: { mode: 2 } })
	})
	assert.equal(result.source, 'status-privacy')
	assert.equal(result.privacyMode, 'CONTACTS')
	assert.equal(result.statusSetting, 'contacts')
	assert.deepEqual(result.recipients, [ALICE, BOB_LID])
})

test('privacy mode ALLOW_LIST sends only to the allow list', () => {
	const result = resolveAudience({
		mode: 'privacy',
		context: ctx({
			privacyAction: { mode: 0, userJid: [CAROL, 'not-a-jid', '1-2@g.us'] }
		})
	})
	assert.equal(result.privacyMode, 'ALLOW_LIST')
	assert.equal(result.statusSetting, 'allowlist')
	assert.deepEqual(result.recipients, [CAROL])
})

test('privacy mode DENY_LIST removes a contact excluded by its LID', () => {
	const result = resolveAudience({
		mode: 'privacy',
		context: ctx({ privacyAction: { mode: 1, userJid: [BOB_LID] } })
	})
	assert.equal(result.privacyMode, 'DENY_LIST')
	assert.equal(result.statusSetting, 'denylist')
	assert.deepEqual(result.recipients, [ALICE])
})

test('privacy mode DENY_LIST removes a contact excluded by its PN', () => {
	const data = ctx({
		privacyAction: { mode: 1, userJid: [BOB_PN] }
	})
	const result = resolveAudience({ mode: 'privacy', context: data })
	assert.deepEqual(result.recipients, [ALICE])
})

test('privacy mode DENY_LIST refuses when an excluded LID has no known PN', () => {
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacyAction: { mode: 1, userJid: ['999@lid'] } })
			}),
		'privacy_unmatched'
	)
})

test('privacy mode CUSTOM_LIST sends only selected lists', () => {
	const result = resolveAudience({
		mode: 'privacy',
		context: ctx({
			privacyAction: {
				mode: 4,
				customLists: [
					{ isSelected: true, userJid: [CAROL] },
					{ isSelected: false, userJid: [ALICE] }
				]
			}
		})
	})
	assert.equal(result.privacyMode, 'CUSTOM_LIST')
	assert.deepEqual(result.recipients, [CAROL])
})

test('privacy mode CLOSE_FRIENDS with no selected members refuses', () => {
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacyAction: { mode: 3, customLists: [{ isSelected: true, userJid: [] }] } })
			}),
		'no_audience'
	)
})

test('a restricted audience with nobody never widens to everyone', () => {
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacyAction: { mode: 0, userJid: [] } })
			}),
		'no_audience'
	)
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacyAction: { mode: 1, userJid: [ALICE, BOB_LID, BOB_PN] } })
			}),
		'no_audience'
	)
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ contacts: [], privacyAction: { mode: 2 } })
			}),
		'no_audience'
	)
})

test('privacy mode without a synced setting refuses instead of guessing', () => {
	expectApiError(
		() => resolveAudience({ mode: 'privacy', context: ctx() }),
		'privacy_unsynced'
	)
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacyAction: { mode: 99 } })
			}),
		'privacy_unsynced'
	)
})

test('coarse privacy query covers the contacts case and refuses deny lists', () => {
	const fallback = resolveAudience({
		mode: 'privacy',
		context: ctx({ privacySettings: { status: 'contacts' } })
	})
	assert.equal(fallback.source, 'privacy-settings')
	assert.deepEqual(fallback.recipients, [ALICE, BOB_LID])

	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacySettings: { status: 'contact_blacklist' } })
			}),
		'privacy_unsynced'
	)
	expectApiError(
		() =>
			resolveAudience({
				mode: 'privacy',
				context: ctx({ privacySettings: { status: 'none' } })
			}),
		'no_audience'
	)
})

test('manual recipients are validated, deduped and never include self', () => {
	const result = resolveAudience({
		mode: 'manual',
		context: ctx(),
		manualRecipients: [ALICE, 'garbage', '123@g.us', SELF, ALICE]
	})
	assert.equal(result.source, 'manual')
	assert.deepEqual(result.recipients, [ALICE])
	expectApiError(
		() =>
			resolveAudience({
				mode: 'manual',
				context: ctx(),
				manualRecipients: ['garbage', SELF]
			}),
		'no_recipients'
	)
})

test('privacy mode enum parsing accepts numbers and names', () => {
	assert.equal(normalizePrivacyMode(0), 'ALLOW_LIST')
	assert.equal(normalizePrivacyMode(1), 'DENY_LIST')
	assert.equal(normalizePrivacyMode(2), 'CONTACTS')
	assert.equal(normalizePrivacyMode('close_friends'), 'CLOSE_FRIENDS')
	assert.equal(normalizePrivacyMode('CUSTOM_LIST'), 'CUSTOM_LIST')
	assert.equal(normalizePrivacyMode('bogus'), undefined)
})
