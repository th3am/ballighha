import {
	areJidsSameUser,
	isHostedLidUser,
	isHostedPnUser,
	isJidBroadcast,
	isJidGroup,
	isJidNewsletter,
	isLidUser,
	isPnUser,
	jidDecode,
	jidNormalizedUser
} from 'baileys'

/** Normalizes a JID, stripping device/agent suffixes. Returns undefined for junk input. */
export function normalizeJid(value: unknown): string | undefined {
	if (typeof value !== 'string') return undefined
	const trimmed = value.trim()
	if (!trimmed) return undefined
	try {
		const normalized = jidNormalizedUser(trimmed)
		return normalized || undefined
	} catch {
		return undefined
	}
}

/** True for a PN or LID user JID (including hosted variants). */
export function isAnyUserJid(jid: string | undefined): boolean {
	if (!jid) return false
	return Boolean(
		isPnUser(jid) || isLidUser(jid) || isHostedPnUser(jid) || isHostedLidUser(jid)
	)
}

export function isPnJid(jid: string | undefined): boolean {
	if (!jid) return false
	return Boolean(isPnUser(jid) || isHostedPnUser(jid))
}

export function isLidJid(jid: string | undefined): boolean {
	if (!jid) return false
	return Boolean(isLidUser(jid) || isHostedLidUser(jid))
}

/**
 * WhatsApp sync uses `0@s.whatsapp.net` (often named "WhatsApp Business") as a
 * placeholder, not a deliverable account. Never store it or include it in a
 * Status audience.
 */
export function isPlaceholderJid(value: unknown): boolean {
	const normalized = normalizeJid(value)
	if (!normalized) return false
	return jidDecode(normalized)?.user === '0'
}

/** Returns a normalized JID only when it is a real, deliverable PN/LID user. */
export function toUserJid(value: unknown): string | undefined {
	const normalized = normalizeJid(value)
	if (!normalized || !isAnyUserJid(normalized)) return undefined
	if (isPlaceholderJid(normalized)) return undefined
	return normalized
}

/** Everything that is not a 1:1 user JID: groups, broadcasts, newsletters, status. */
export function isCollectiveJid(jid: string | undefined): boolean {
	if (!jid) return false
	return Boolean(
		isJidGroup(jid) || isJidBroadcast(jid) || isJidNewsletter(jid) || jid === 'status@broadcast'
	)
}

export function isSameUser(a: string | undefined, b: string | undefined): boolean {
	if (!a || !b) return false
	try {
		return areJidsSameUser(a, b)
	} catch {
		return false
	}
}

export function jidUser(jid: string | undefined): string | undefined {
	if (!jid) return undefined
	try {
		return jidDecode(jid)?.user
	} catch {
		return undefined
	}
}
