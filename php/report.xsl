<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet xmlns:xsl="http://www.w3.org/1999/XSL/Transform" version="1.0">
  <xsl:output method="html" encoding="UTF-8"/>
  <xsl:template match="/">
    <html>
      <head>
        <title>Отчет просроченных выдач</title>
        <style>
          body { font-family: Arial, sans-serif; margin: 16px; }
          table { border-collapse: collapse; width: 100%; }
          th, td { border: 1px solid #333; padding: 8px; }
          th { background: #444; color: #fff; }
        </style>
      </head>
      <body>
        <h1>Отчет по просроченным книгам</h1>
        <table>
          <tr><th>ID</th><th>Инв. номер</th><th>Название</th><th>Автор</th><th>Чит. билет</th><th>Дата выдачи</th><th>Дней просрочки</th></tr>
          <xsl:for-each select="overdue/loan">
            <tr>
              <td><xsl:value-of select="loan_id"/></td>
              <td><xsl:value-of select="inventory_number"/></td>
              <td><xsl:value-of select="title"/></td>
              <td><xsl:value-of select="author"/></td>
              <td><xsl:value-of select="reader_card"/></td>
              <td><xsl:value-of select="date_taken"/></td>
              <td><xsl:value-of select="days_overdue"/></td>
            </tr>
          </xsl:for-each>
        </table>
      </body>
    </html>
  </xsl:template>
</xsl:stylesheet>
