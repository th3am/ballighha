import type { WAMediaUpload } from 'baileys'
import sharp from 'sharp'
import type { AppConfig } from './config.js'
import { badRequest } from './errors.js'

export interface PreparedImage {
	image: Buffer
	/** Base64 JPEG thumbnail for the Status preview. */
	jpegThumbnail: string
	width?: number
	height?: number
	mimetype?: string
}

const THUMBNAIL_SIZE = 32
const THUMBNAIL_QUALITY = 50

function mimeForFormat(format: string | undefined): string | undefined {
	if (!format) return undefined
	switch (format.toLowerCase()) {
		case 'jpeg':
		case 'jpg':
			return 'image/jpeg'
		case 'png':
			return 'image/png'
		case 'webp':
			return 'image/webp'
		case 'gif':
			return 'image/gif'
		case 'heif':
			return 'image/heic'
		default:
			return `image/${format.toLowerCase()}`
	}
}

async function downloadMediaBuffer(url: string, config: AppConfig): Promise<Buffer> {
	let response: Response
	try {
		response = await fetch(url, {
			signal: AbortSignal.timeout(config.mediaUploadTimeoutMs)
		})
	} catch (error) {
		throw badRequest(
			'media_download_failed',
			`Failed to download media: ${(error as Error).message}`
		)
	}
	if (!response.ok) {
		throw badRequest(
			'media_download_failed',
			`Media URL responded with HTTP ${response.status}.`
		)
	}
	const declaredLength = Number(response.headers.get('content-length') ?? NaN)
	if (Number.isFinite(declaredLength) && declaredLength > config.maxMediaBytes) {
		throw badRequest('media_too_large', `Media exceeds ${config.maxMediaBytes} bytes.`)
	}
	const buffer = Buffer.from(await response.arrayBuffer())
	if (!buffer.length) {
		throw badRequest('invalid_media', 'Downloaded media is empty.')
	}
	if (buffer.length > config.maxMediaBytes) {
		throw badRequest('media_too_large', `Media exceeds ${config.maxMediaBytes} bytes.`)
	}
	return buffer
}

/**
 * Normalises a Status image and generates the JPEG preview thumbnail WhatsApp
 * uses in the Status ring / recent updates list. Without jpegThumbnail the
 * preview shows a generic placeholder even though the full image opens fine.
 */
export async function prepareImageForStatus(
	upload: WAMediaUpload,
	config: AppConfig
): Promise<PreparedImage> {
	let buffer: Buffer
	if (Buffer.isBuffer(upload)) {
		buffer = upload
	} else if ('url' in upload) {
		buffer = await downloadMediaBuffer(upload.url.toString(), config)
	} else {
		throw badRequest('unsupported_media_source', 'Stream media uploads are not supported.')
	}
	if (!buffer.length) {
		throw badRequest('invalid_media', 'Image is empty.')
	}

	try {
		const metadata = await sharp(buffer).metadata()
		const thumbnail = await sharp(buffer)
			.rotate()
			.resize({
				width: THUMBNAIL_SIZE,
				height: THUMBNAIL_SIZE,
				fit: 'inside',
				withoutEnlargement: true
			})
			.jpeg({ quality: THUMBNAIL_QUALITY })
			.toBuffer()
		return {
			image: buffer,
			jpegThumbnail: thumbnail.toString('base64'),
			...(metadata.width ? { width: metadata.width } : {}),
			...(metadata.height ? { height: metadata.height } : {}),
			...(mimeForFormat(metadata.format) ? { mimetype: mimeForFormat(metadata.format) } : {})
		}
	} catch (error) {
		throw badRequest('invalid_image', `Could not read image: ${(error as Error).message}`)
	}
}
