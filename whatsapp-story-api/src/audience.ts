import { ApiError, badRequest, conflict } from './errors.js'
import { isLidJid, isPnJid, jidUser, normalizeJid, toUserJid } from './jid.js'

/**
 * How the Status audience is built.
 *
 * - privacy   : follow the phone's synced Status privacy setting
 * - contacts  : every saved contact, regardless of the phone privacy setting
 * - all-known : saved contacts plus every 1:1 user seen on the account
 * - manual    : explicit recipient list supplied by the caller
 */
export type AudienceModeOption = 'privacy' | 'contacts' | 'all-known'
export type AudienceRequestMode = AudienceModeOption | 'manual'

/** `<meta status_setting="...">` value sent with a personal Status post. */
export type StatusSetting = 'contacts' | 'allowlist' | 'denylist'

export type PrivacyModeName =
	| 'ALLOW_LIST'
	| 'DENY_LIST'
	| 'CONTACTS'
	| 'CLOSE_FRIENDS'
	| 'CUSTOM_LIST'

export interface AudienceContact {
	id: string
	lid?: string
	phoneNumber?: string
	name?: string
	notify?: string
	saved?: boolean
}

export interface StatusPrivacyCustomListShape {
	listId?: string | null
	name?: string | null
	isSelected?: boolean | null
	userJid?: string[] | null
}

export interface StatusPrivacyActionShape {
	mode?: number | string | null
	userJid?: string[] | null
	customLists?: StatusPrivacyCustomListShape[] | null
}

export interface AudienceContext {
	contacts: AudienceContact[]
	privacyAction?: StatusPrivacyActionShape | null
	privacySettings?: Record<string, string> | null
	/** The account's own JIDs (PN and/or LID). Never a recipient. */
	selfJids?: string[]
	lidToPn?: Record<string, string>
	pnToLid?: Record<string, string>
}

export type AudienceSource =
	| 'manual'
	| 'contacts'
	| 'known'
	| 'status-privacy'
	| 'privacy-settings'

export interface AudienceResolution {
	requestedMode: AudienceRequestMode
	source: AudienceSource
	/** Resolved Status privacy mode when the phone setting was used. */
	privacyMode?: PrivacyModeName
	/** Privacy value for the Status stanza's `<meta status_setting>` node. */
	statusSetting: StatusSetting
	/** Candidate user JIDs. The publisher converts these to the account's addressing form. */
	recipients: string[]
	totalContacts: number
	totalSaved: number
}

const PRIVACY_MODE_BY_NUMBER: Record<number, PrivacyModeName> = {
	0: 'ALLOW_LIST',
	1: 'DENY_LIST',
	2: 'CONTACTS',
	3: 'CLOSE_FRIENDS',
	4: 'CUSTOM_LIST'
}

const PRIVACY_MODE_NAMES = new Set<PrivacyModeName>([
	'ALLOW_LIST',
	'DENY_LIST',
	'CONTACTS',
	'CLOSE_FRIENDS',
	'CUSTOM_LIST'
])

export function normalizePrivacyMode(
	mode: number | string | null | undefined
): PrivacyModeName | undefined {
	if (typeof mode === 'number') return PRIVACY_MODE_BY_NUMBER[mode]
	if (typeof mode === 'string') {
		const upper = mode.toUpperCase()
		if (PRIVACY_MODE_NAMES.has(upper as PrivacyModeName)) return upper as PrivacyModeName
		const numeric = Number(mode)
		if (Number.isInteger(numeric)) return PRIVACY_MODE_BY_NUMBER[numeric]
	}
	return undefined
}

interface MappingTables {
	lidToPn: Map<string, string>
	pnToLid: Map<string, string>
}

function buildMappings(ctx: AudienceContext): MappingTables {
	const lidToPn = new Map<string, string>()
	const pnToLid = new Map<string, string>()
	const link = (pnRaw: unknown, lidRaw: unknown) => {
		const pn = toUserJid(pnRaw)
		const lid = toUserJid(lidRaw)
		if (!pn || !lid || !isPnJid(pn) || !isLidJid(lid)) return
		lidToPn.set(lid, pn)
		pnToLid.set(pn, lid)
	}

	for (const [lid, pn] of Object.entries(ctx.lidToPn ?? {})) link(pn, lid)
	for (const [pn, lid] of Object.entries(ctx.pnToLid ?? {})) link(pn, lid)

	for (const contact of ctx.contacts) {
		const id = toUserJid(contact.id)
		const lid = toUserJid(contact.lid) ?? (isLidJid(id) ? id : undefined)
		const pn = toUserJid(contact.phoneNumber) ?? (isPnJid(id) ? id : undefined)
		link(pn, lid)
	}
	return { lidToPn, pnToLid }
}

/** Identity of a JID: PN number when known, otherwise the LID itself. */
export function canonicalIdentity(jidRaw: string, maps: MappingTables): string | undefined {
	const jid = toUserJid(jidRaw)
	if (!jid) return undefined
	const user = jidUser(jid)
	if (!user) return undefined
	if (isPnJid(jid)) return `pn:${user}`
	if (isLidJid(jid)) {
		const pn = maps.lidToPn.get(jid)
		const pnUser = pn ? jidUser(pn) : undefined
		return pnUser ? `pn:${pnUser}` : `lid:${user}`
	}
	return undefined
}

/** The JID we send to for a contact: LID when known, else PN. */
export function recipientJidForContact(contact: AudienceContact): string | undefined {
	const id = toUserJid(contact.id)
	const lid = toUserJid(contact.lid) ?? (isLidJid(id) ? id : undefined)
	const pn = toUserJid(contact.phoneNumber) ?? (isPnJid(id) ? id : undefined)
	return lid ?? pn ?? id
}

function isSavedContact(contact: AudienceContact): boolean {
	if (typeof contact.saved === 'boolean') return contact.saved
	return Boolean(contact.name?.trim())
}

function resolveCandidates(
	rawCandidates: string[],
	maps: MappingTables,
	selfKeys: Set<string>
): string[] {
	const byIdentity = new Map<string, string>()
	for (const raw of rawCandidates) {
		const jid = toUserJid(raw)
		if (!jid) continue
		const identity = canonicalIdentity(jid, maps)
		if (!identity) continue
		if (selfKeys.has(identity)) continue
		if (!byIdentity.has(identity)) byIdentity.set(identity, jid)
	}
	return [...byIdentity.entries()]
		.sort(([a], [b]) => a.localeCompare(b))
		.map(([, jid]) => jid)
}

function selfIdentities(ctx: AudienceContext, maps: MappingTables): Set<string> {
	const keys = new Set<string>()
	for (const raw of ctx.selfJids ?? []) {
		const jid = toUserJid(raw)
		if (!jid) continue
		const identity = canonicalIdentity(jid, maps)
		if (identity) keys.add(identity)
		// A PN self JID also blocks the LID form and vice versa when mapped
		const lid = maps.pnToLid.get(jid)
		if (lid) keys.add(`lid:${jidUser(lid)}`)
		const pn = maps.lidToPn.get(jid)
		if (pn) keys.add(`pn:${jidUser(pn)}`)
	}
	return keys
}

function savedRecipientJids(contacts: AudienceContact[]): string[] {
	const jids: string[] = []
	for (const contact of contacts) {
		if (!isSavedContact(contact)) continue
		const jid = recipientJidForContact(contact)
		if (jid) jids.push(jid)
	}
	return jids
}

function knownRecipientJids(contacts: AudienceContact[]): string[] {
	const jids: string[] = []
	for (const contact of contacts) {
		const jid = recipientJidForContact(contact)
		if (jid) jids.push(jid)
	}
	return jids
}

function resolveFromPrivacy(
	ctx: AudienceContext,
	maps: MappingTables,
	selfKeys: Set<string>,
	saved: AudienceContact[]
): {
	candidates: string[]
	source: AudienceSource
	privacyMode?: PrivacyModeName
	statusSetting: StatusSetting
} {
	const action = ctx.privacyAction
	if (action) {
		const mode = normalizePrivacyMode(action.mode)
		if (!mode) {
			throw conflict(
				'privacy_unsynced',
				'The Status privacy mode has not reached this session yet. Retry after app state sync finishes.'
			)
		}

		let raw: string[]
		switch (mode) {
			case 'CONTACTS':
				raw = savedRecipientJids(saved)
				break
			case 'ALLOW_LIST':
				raw = (action.userJid ?? []).map(j => toUserJid(j)).filter(Boolean) as string[]
				break
			case 'DENY_LIST': {
				const excluded = (action.userJid ?? [])
					.map(j => toUserJid(j))
					.filter(Boolean) as string[]
				for (const jid of excluded) {
					// A privacy-id exclusion whose phone number is unknown could still
					// match a saved contact, so refuse instead of leaking the Status.
					if (isLidJid(jid) && !maps.lidToPn.has(jid)) {
						throw conflict(
							'privacy_unmatched',
							'The Status deny list names someone this session cannot map to a phone number yet.',
							{ unmatched: [jid] }
						)
					}
				}
				const excludedKeys = new Set(
					excluded.map(jid => canonicalIdentity(jid, maps)).filter(Boolean) as string[]
				)
				raw = savedRecipientJids(saved).filter(jid => {
					const identity = canonicalIdentity(jid, maps)
					return !identity || !excludedKeys.has(identity)
				})
				break
			}
			case 'CLOSE_FRIENDS':
			case 'CUSTOM_LIST':
				raw = (action.customLists ?? [])
					.filter(list => list.isSelected === true)
					.flatMap(list => list.userJid ?? [])
					.map(j => toUserJid(j))
					.filter(Boolean) as string[]
				break
			default:
				throw conflict('privacy_unsynced', 'Unknown Status privacy mode.')
		}

		const statusSetting: StatusSetting =
			mode === 'CONTACTS'
				? 'contacts'
				: mode === 'DENY_LIST'
					? 'denylist'
					: 'allowlist'
		const recipients = resolveCandidates(raw, maps, selfKeys)
		if (!recipients.length) {
			throw badRequest('no_audience', 'No contacts to share the Status with.')
		}
		return {
			candidates: recipients,
			source: 'status-privacy',
			privacyMode: mode,
			statusSetting
		}
	}

	// No detailed app-state action yet: fall back to the coarse privacy query.
	const coarse = ctx.privacySettings?.status?.toLowerCase()
	if (coarse === 'contacts' || coarse === 'all') {
		const recipients = resolveCandidates(savedRecipientJids(saved), maps, selfKeys)
		if (!recipients.length) {
			throw badRequest('no_audience', 'No contacts to share the Status with.')
		}
		return { candidates: recipients, source: 'privacy-settings', statusSetting: 'contacts' }
	}
	if (coarse === 'none') {
		throw badRequest('no_audience', 'Your Status privacy setting shares with nobody.')
	}
	throw conflict(
		'privacy_unsynced',
		'Your Status audience has not reached this session yet. Retry after app state sync finishes.'
	)
}

export function resolveAudience(params: {
	mode: AudienceRequestMode
	context: AudienceContext
	manualRecipients?: string[]
}): AudienceResolution {
	const { context: ctx, mode } = params
	const maps = buildMappings(ctx)
	const selfKeys = selfIdentities(ctx, maps)
	const validContacts = ctx.contacts.filter(contact => recipientJidForContact(contact))
	const saved = validContacts.filter(isSavedContact)

	if (mode === 'manual') {
		const raw = params.manualRecipients ?? []
		const recipients = resolveCandidates(raw, maps, selfKeys)
		if (!recipients.length) {
			throw badRequest('no_recipients', 'No valid recipient JIDs were supplied.')
		}
		return {
			requestedMode: 'manual',
			source: 'manual',
			statusSetting: 'allowlist',
			recipients,
			totalContacts: validContacts.length,
			totalSaved: saved.length
		}
	}

	if (mode === 'contacts') {
		const recipients = resolveCandidates(savedRecipientJids(saved), maps, selfKeys)
		if (!recipients.length) {
			throw badRequest('no_audience', 'No saved contacts to share the Status with.')
		}
		return {
			requestedMode: 'contacts',
			source: 'contacts',
			statusSetting: 'contacts',
			recipients,
			totalContacts: validContacts.length,
			totalSaved: saved.length
		}
	}

	if (mode === 'all-known') {
		const recipients = resolveCandidates(knownRecipientJids(validContacts), maps, selfKeys)
		if (!recipients.length) {
			throw badRequest('no_audience', 'No known contacts to share the Status with.')
		}
		return {
			requestedMode: 'all-known',
			source: 'known',
			statusSetting: 'allowlist',
			recipients,
			totalContacts: validContacts.length,
			totalSaved: saved.length
		}
	}

	const privacy = resolveFromPrivacy(ctx, maps, selfKeys, saved)
	return {
		requestedMode: 'privacy',
		source: privacy.source,
		...(privacy.privacyMode ? { privacyMode: privacy.privacyMode } : {}),
		statusSetting: privacy.statusSetting,
		recipients: privacy.candidates,
		totalContacts: validContacts.length,
		totalSaved: saved.length
	}
}

/** Parse a user-supplied audience mode, rejecting unknown strings. */
export function parseAudienceMode(value: unknown, fallback: AudienceModeOption): AudienceModeOption {
	if (value === undefined || value === null || value === '') return fallback
	if (value === 'privacy' || value === 'contacts' || value === 'all-known') return value
	throw badRequest(
		'invalid_audience_mode',
		`audience must be one of: privacy, contacts, all-known (got ${JSON.stringify(value)})`
	)
}

export { ApiError }
