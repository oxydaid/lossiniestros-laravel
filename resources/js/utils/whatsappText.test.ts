import { expect, test } from 'vite-plus/test';
import { renderWhatsAppText } from './whatsappText';

test.each([
    ['*tebal* _miring_ ~coret~', '<strong>tebal</strong> <em>miring</em> <s>coret</s>'],
    ['*_dua gaya_*', '<strong><em>dua gaya</em></strong>'],
    ['*satu* *dua*, (*tiga*)', '<strong>satu</strong> <strong>dua</strong>, (<strong>tiga</strong>)'],
    ['2*3*4 nama_file_ini * bukan *', '2*3*4 nama_file_ini * bukan *'],
    ['*beda\nbaris*', '*beda\nbaris*'],
    ['- satu\n* dua', '• satu\n• dua'],
])('formats %j', (text, html) => {
    expect(renderWhatsAppText(text)).toBe(html);
});

test('keeps quotes, code and links intact', () => {
    expect(renderWhatsAppText('> *kutip*\nlanjut')).toMatch(
        /^<blockquote [^>]+><strong>kutip<\/strong><\/blockquote>lanjut$/,
    );
    expect(renderWhatsAppText('`*a*` ```_b_\n<i>```')).toMatch(
        /^<code [^>]+>\*a\*<\/code> <code [^>]+>_b_\n&#60;i&#62;<\/code>$/,
    );
    expect(renderWhatsAppText('*https://a.id/_x_/b?c=1&d=2*.')).toMatch(
        /^<strong><a href="https:\/\/a\.id\/_x_\/b\?c=1&#38;d=2" [^>]+>[^<]+<\/a><\/strong>\.$/,
    );
});

test('escapes HTML typed by the officer', () => {
    const html = renderWhatsAppText(
        '<img src=x onerror=alert(1)> https://a.id/"onmouseover=alert(1) javascript:alert(1)',
    );
    expect(html).not.toContain('<img');
    expect(html).toContain('href="https://a.id/"');
    expect(html).toContain('&#34;onmouseover');
});
