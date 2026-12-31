import assert from 'node:assert/strict'
import { test } from 'node:test'
import sharp from 'sharp'
import type { AppConfig } from '../src/config.js'
import { prepareImageForStatus } from '../src/media.js'

const config = { mediaUploadTimeoutMs: 10_000, maxMediaBytes: 10 * 1024 * 1024 } as AppConfig

test('status image gets a JPEG jpegThumbnail and dimensions', async () => {
	const source = await sharp({
		create: {
			width: 1000,
			height: 500,
			channels: 3,
			background: { r: 30, g: 120, b: 255 }
		}
	})
		.png()
		.toBuffer()

	const prepared = await prepareImageForStatus(source, config)
	assert.equal(prepared.width, 1000)
	assert.equal(prepared.height, 500)
	assert.equal(prepared.mimetype, 'image/png')
	assert.ok(prepared.image.equals(source))
	assert.ok(prepared.jpegThumbnail.length > 100)

	const thumb = Buffer.from(prepared.jpegThumbnail, 'base64')
	assert.equal(thumb[0], 0xff)
	assert.equal(thumb[1], 0xd8)
	assert.equal(thumb[2], 0xff)
	const meta = await sharp(thumb).metadata()
	assert.equal(meta.format, 'jpeg')
	assert.ok((meta.width ?? 0) <= 32)
	assert.ok((meta.height ?? 0) <= 32)
})

test('small images are not enlarged and invalid images fail closed', async () => {
	const small = await sharp({
		create: {
			width: 16,
			height: 12,
			channels: 3,
			background: { r: 200, g: 50, b: 50 }
		}
	})
		.jpeg()
		.toBuffer()
	const prepared = await prepareImageForStatus(small, config)
	const thumb = await sharp(Buffer.from(prepared.jpegThumbnail, 'base64')).metadata()
	assert.equal(thumb.width, 16)
	assert.equal(thumb.height, 12)

	await assert.rejects(
		() => prepareImageForStatus(Buffer.from('not an image'), config),
		(error: unknown) => {
			assert.equal((error as { code?: string }).code, 'invalid_image')
			return true
		}
	)
})
