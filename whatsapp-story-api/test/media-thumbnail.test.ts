import assert from 'node:assert/strict'
import { mkdtemp, rm, writeFile } from 'node:fs/promises'
import { tmpdir } from 'node:os'
import path from 'node:path'
import { test } from 'node:test'
import { generateThumbnail } from 'baileys'
import sharp from 'sharp'

test('Baileys generates a JPEG thumbnail and dimensions for image statuses', async () => {
	const directory = await mkdtemp(path.join(tmpdir(), 'status-thumb-'))
	const image = path.join(directory, 'image.png')

	try {
		await writeFile(image, await sharp({
			create: { width: 64, height: 32, channels: 3, background: '#25d366' }
		}).png().toBuffer())

		const result = await generateThumbnail(image, 'image', {})
		const thumbnail = Buffer.from(result.thumbnail ?? '', 'base64')
		assert.deepEqual(result.originalImageDimensions, { width: 64, height: 32 })
		assert.equal(thumbnail.subarray(0, 3).toString('hex'), 'ffd8ff')
		assert.ok(thumbnail.length > 0)
	} finally {
		await rm(directory, { recursive: true, force: true })
	}
})
