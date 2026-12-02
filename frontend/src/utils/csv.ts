export type ParsedCsv = { headers: string[]; rows: Record<string, string>[] }

/** Parse RFC-style CSV records, including quoted commas, escaped quotes and embedded newlines. */
export function parseCsv(text: string): ParsedCsv {
  const source = text.replace(/^\uFEFF/, '')
  const records: string[][] = []
  let record: string[] = []
  let value = ''
  let quoted = false
  let closedQuote = false

  const pushField = () => {
    record.push(value)
    value = ''
    closedQuote = false
  }
  const pushRecord = () => {
    pushField()
    if (record.some(cell => cell.trim() !== '')) records.push(record)
    record = []
  }

  for (let index = 0; index < source.length; index += 1) {
    const char = source[index]
    if (quoted) {
      if (char === '"' && source[index + 1] === '"') {
        value += '"'
        index += 1
      } else if (char === '"') {
        quoted = false
        closedQuote = true
      } else if (char === '\r' && source[index + 1] === '\n') {
        value += '\n'
        index += 1
      } else {
        value += char
      }
      continue
    }

    if (char === ',' ) {
      pushField()
    } else if (char === '\n' || char === '\r') {
      if (char === '\r' && source[index + 1] === '\n') index += 1
      pushRecord()
    } else if (char === '"') {
      if (value.length !== 0 || closedQuote) throw new Error('Format CSV tidak valid: tanda kutip harus mengawali nilai kolom.')
      quoted = true
    } else {
      if (closedQuote && char.trim() !== '') throw new Error('Format CSV tidak valid: ada karakter setelah tanda kutip penutup.')
      if (!closedQuote) value += char
    }
  }
  if (quoted) throw new Error('Format CSV tidak valid: tanda kutip belum ditutup.')
  if (record.length > 0 || value.length > 0 || closedQuote) pushRecord()
  if (!records.length) throw new Error('CSV tidak memiliki baris data.')

  const headers = records[0].map(header => header.trim())
  if (headers.some(header => !header)) throw new Error('Header CSV tidak boleh kosong.')
  const normalizedHeaders = headers.map(header => header.toLocaleLowerCase())
  if (new Set(normalizedHeaders).size !== normalizedHeaders.length) throw new Error('Header CSV harus unik.')
  const rows = records.slice(1).map((cells, index) => {
    if (cells.length !== headers.length) {
      throw new Error(`Jumlah kolom CSV pada baris ${index + 2} tidak sesuai dengan header.`)
    }
    return Object.fromEntries(headers.map((header, column) => [header, cells[column].trim()]))
  })
  if (!rows.length) throw new Error('CSV tidak memiliki baris data.')
  return { headers, rows }
}
