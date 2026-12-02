import { describe, expect, it } from 'vitest'
import { parseCsv } from '../src/utils/csv'

describe('synthetic import CSV parser', () => {
  it('reads BOM, CRLF, quoted commas, escaped quotes and embedded newlines', () => {
    const parsed = parseCsv('\uFEFFNama,Catatan\r\n"Alya, Putri","baris satu\r\nbaris ""dua"""\r\nBima,Catatan biasa\r\n')

    expect(parsed.headers).toEqual(['Nama', 'Catatan'])
    expect(parsed.rows).toEqual([
      { Nama: 'Alya, Putri', Catatan: 'baris satu\nbaris "dua"' },
      { Nama: 'Bima', Catatan: 'Catatan biasa' },
    ])
  })

  it('rejects malformed or ambiguous records instead of silently shifting columns', () => {
    expect(() => parseCsv('Nama,Telepon\n"Alya,0812')).toThrow('tanda kutip belum ditutup')
    expect(() => parseCsv('Nama,Telepon\nAlya')).toThrow('Jumlah kolom CSV pada baris 2')
    expect(() => parseCsv('Nama,nama\nAlya,0812')).toThrow('harus unik')
  })
})
