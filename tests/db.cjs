const fs = require('node:fs');
const path = require('node:path');
const mysql = require('mysql2/promise');

const database = process.env.TEST_DB_NAME || 'posyandu_digital_test';

if (!/^[a-zA-Z0-9_]+_test$/.test(database)) {
  throw new Error('TEST_DB_NAME must end with _test; refusing to reset another database.');
}

const connectionOptions = {
  host: process.env.POSYANDU_DB_HOST || '127.0.0.1',
  user: process.env.POSYANDU_DB_USER || 'root',
  password: process.env.POSYANDU_DB_PASS || '',
  multipleStatements: true,
};

async function connect() {
  return mysql.createConnection(connectionOptions);
}

async function resetDatabase() {
  const connection = await connect();
  try {
    const schemaPath = path.join(__dirname, '..', 'database', 'posyandu_digital.sql');
    const schema = fs.readFileSync(schemaPath, 'utf8')
      .replace(/\bposyandu_digital\b/g, database);
    await connection.query(schema);
  } finally {
    await connection.end();
  }
}

async function query(sql, values = []) {
  const connection = await mysql.createConnection({
    ...connectionOptions,
    database,
    multipleStatements: false,
  });
  try {
    const [rows] = await connection.execute(sql, values);
    return rows;
  } finally {
    await connection.end();
  }
}

async function scalar(sql, values = []) {
  const rows = await query(sql, values);
  return Number(Object.values(rows[0])[0]);
}

module.exports = { database, query, resetDatabase, scalar };
