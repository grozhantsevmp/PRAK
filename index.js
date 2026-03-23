const express = require('express');
const axios = require('axios');
const bodyParser = require('body-parser');
const { XMLParser } = require('fast-xml-parser');
const fs = require('fs');
const path = require('path');
const { Low, JSONFile } = require('lowdb');
const { nanoid } = require('nanoid');

require('dotenv').config();

const app = express();
const PORT = process.env.PORT || 3000;
const SOAP_URL = process.env.LEGACY_SOAP_URL || 'http://localhost:8080/php/soap-server.php';
const REPORT_URL = process.env.LEGACY_REPORT_URL || 'http://localhost:8080/php/report.php';

app.use(bodyParser.json());
app.use(express.static(path.join(__dirname, 'public')));

// LowDB for digital resources
const dbFile = path.join(__dirname, 'data', 'digital-db.json');
if (!fs.existsSync(path.dirname(dbFile))) fs.mkdirSync(path.dirname(dbFile), { recursive: true });
const adapter = new JSONFile(dbFile);
const db = new Low(adapter);

async function initDB() {
  await db.read();
  db.data = db.data || { DigitalResource: [], DownloadLog: [] };
  if (!db.data.DigitalResource.length) {
    db.data.DigitalResource = [
      { id: '1', title: 'Clean Code', author: 'Robert C. Martin', format: 'pdf', fileSize: '4MB', tags: ['programming', 'best practices'], downloadCount: 0 },
      { id: '2', title: 'Master and Margarita', author: 'Mikhail Bulgakov', format: 'epub', fileSize: '5MB', tags: ['fiction', 'classic'], downloadCount: 0 },
      { id: '3', title: 'Podcast on AI', author: 'OpenAI', format: 'mp3', fileSize: '20MB', tags: ['ai', 'podcast'], downloadCount: 0 }
    ];
    await db.write();
  }
}

const xmlParser = new XMLParser({ ignoreAttributes: false, attributeNamePrefix: '' });

function parseXmlOuter(rawResult) {
  if (!rawResult) return null;
  if (typeof rawResult === 'object' && rawResult['#text']) rawResult = rawResult['#text'];
  if (typeof rawResult !== 'string') return rawResult;
  try {
    const parsed = xmlParser.parse(rawResult);
    return parsed;
  } catch (err) {
    return null;
  }
}

// helper for SOAP call
async function soapCall(action, bodyXml) {
  const soapEnvelope = `<?xml version="1.0" encoding="UTF-8"?>\n<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:lib="http://library.example.com/">\n  <soapenv:Header/>\n  <soapenv:Body>${bodyXml}</soapenv:Body>\n</soapenv:Envelope>`;

  const resp = await axios.post(SOAP_URL, soapEnvelope, {
    headers: { 'Content-Type': 'text/xml;charset=UTF-8', SOAPAction: action || '' },
    timeout: 10000,
  });
  return resp.data;
}

async function testSoap() {
  try {
    const xmlResp = await soapCall('getBookByInventory', '<getBookByInventory><inventory_number>LIB-2024-001</inventory_number></getBookByInventory>');
    console.log('SOAP server responsive (test):', !!xmlResp);
  } catch (err) {
    console.warn('Warning: SOAP server недоступен на', SOAP_URL, '->', err.message);
  }
}

app.get('/api/physical/books', async (req, res) => {
  try {
    const { author, inventory_number } = req.query;
    let soapBody;

    if (inventory_number) {
      soapBody = `<getBookByInventory><inventory_number>${inventory_number}</inventory_number></getBookByInventory>`;
    } else if (author) {
      soapBody = `<searchBooksByAuthor><author_name>${author}</author_name></searchBooksByAuthor>`;
    } else {
      return res.status(400).json({ error: 'author или inventory_number необходим' });
    }

    const soapResp = await soapCall('searchBooksByAuthor', soapBody);
    const parsed = xmlParser.parse(soapResp);

    const body = parsed['soapenv:Envelope']?.['soapenv:Body'] || parsed['SOAP-ENV:Envelope']?.['SOAP-ENV:Body'] || parsed['Envelope']?.['Body'];
    const rawResult = body?.getBookByInventoryResponse?.return || body?.searchBooksByAuthorResponse?.return;

    if (!rawResult) {
      return res.status(500).json({ error: 'Неверный ответ от SOAP' });
    }

    let parsedInner = rawResult;
    if (typeof rawResult === 'string' || (typeof rawResult === 'object' && rawResult['#text'])) {
      parsedInner = parseXmlOuter(rawResult);
    }

    if (parsedInner && parsedInner.books && parsedInner.books.book) {
      const books = Array.isArray(parsedInner.books.book) ? parsedInner.books.book : [parsedInner.books.book];
      return res.json({ books });
    }

    if (parsedInner && parsedInner.book) {
      return res.json({ books: [parsedInner.book] });
    }

    // direct object from SOAP w/o XML container
    if (rawResult.books && rawResult.books.book) {
      const books = Array.isArray(rawResult.books.book) ? rawResult.books.book : [rawResult.books.book];
      return res.json({ books });
    }
    if (rawResult.book) {
      return res.json({ books: [rawResult.book] });
    }

    return res.json({ books: [] });
  } catch (err) {
    console.error(err.message);
    return res.status(502).json({ error: 'Ошибка при обращении к SOAP-серверу' });
  }
});

app.post('/api/physical/loan', async (req, res) => {
  try {
    const { inventory_number, reader_card } = req.body;
    if (!inventory_number || !reader_card) {
      return res.status(400).json({ error: 'inventory_number и reader_card обязательны' });
    }

    const body = `<registerLoan><inventory_number>${inventory_number}</inventory_number><reader_card>${reader_card}</reader_card></registerLoan>`;
    const soapResp = await soapCall('registerLoan', body);
    const parsed = xmlParser.parse(soapResp);
    const response = parsed['soapenv:Envelope']?.['soapenv:Body']?.registerLoanResponse?.return || parsed['SOAP-ENV:Envelope']?.['SOAP-ENV:Body']?.registerLoanResponse?.return;

    if (!response) return res.status(502).json({ error: 'Неверный ответ SOAP' });
    return res.json(response);
  } catch (err) {
    console.error(err.message);
    return res.status(502).json({ error: 'Ошибка при регистрации выдачи' });
  }
});

app.get('/api/digital/resources', async (req, res) => {
  await db.read();
  res.json({ resources: db.data.DigitalResource });
});

app.post('/api/digital/download', async (req, res) => {
  const { resourceId, userId } = req.body;
  if (!resourceId || !userId) {
    return res.status(400).json({ error: 'resourceId и userId обязательны' });
  }

  await db.read();
  const resource = db.data.DigitalResource.find((r) => r.id === resourceId);
  if (!resource) return res.status(404).json({ error: 'Ресурс не найден' });

  resource.downloadCount = (resource.downloadCount || 0) + 1;
  const log = { id: nanoid(), resourceId, userId, timestamp: new Date().toISOString() };
  db.data.DownloadLog.push(log);
  await db.write();

  res.json({ success: true, downloadLink: `/downloads/${resourceId}`, log });
});

app.get('/api/internal/overdue-report', async (req, res) => {
  try {
    const url = `${REPORT_URL}?type=overdue&raw=1`;
    const response = await axios.get(url, { timeout: 10000 });
    const parsed = xmlParser.parse(response.data);
    const loans = parsed.overdue?.loan ? (Array.isArray(parsed.overdue.loan) ? parsed.overdue.loan : [parsed.overdue.loan]) : [];
    res.json({ data: loans });
  } catch (err) {
    console.error('Overdue report error', err.message);
    res.status(502).json({ error: 'Не удалось получить просрочку' });
  }
});

app.listen(PORT, async () => {
  await initDB();
  await testSoap();
  console.log(`Node.js API gateway запущен на http://localhost:${PORT}`);
});
