// Vercel version of api/quotes.php: ticker quotes — National Bank of Kazakhstan rates (USD, EUR, RUB)
// and Brent / WTI oil. The answer is cached by Vercel's CDN for 3 hours.
// Oil needs a free Alpha Vantage key (https://www.alphavantage.co/support/#api-key) in the
// environment variable AV_KEY. Without it oil keeps the built-in values.
const ORDER = ["Brent", "WTI", "USD/KZT", "EUR/KZT", "RUB/KZT"];
const BASE = [
  { n: "Brent", c: "$", v: 90.18, ch: 0.54 },
  { n: "WTI", c: "$", v: 81.13, ch: -0.95 },
  { n: "USD/KZT", c: "₸", v: 466.43, ch: -0.65 },
  { n: "EUR/KZT", c: "₸", v: 507.15, ch: -0.59 },
  { n: "RUB/KZT", c: "₸", v: 5.66, ch: 0.0 },
];

let last = null; // last good answer while this instance is warm

const get = async (url) => {
  const r = await fetch(url, {
    headers: { "User-Agent": "Mozilla/5.0 (site quotes)" },
    signal: AbortSignal.timeout(8000),
  });
  if (!r.ok) throw new Error(`${url} -> ${r.status}`);
  return r.text();
};
const num = (s) => parseFloat(String(s || "").replace(",", "."));
const tag = (xml, t) => {
  const m = xml.match(new RegExp(`<${t}>\\s*([^<]*?)\\s*</${t}>`));
  return m ? m[1] : "";
};
const round2 = (x) => Math.round(x * 100) / 100;

module.exports = async (req, res) => {
  const out = {};
  for (const q of last || BASE) out[q.n] = q;

  // 1) Official National Bank of Kazakhstan rates
  try {
    const xml = await get("https://nationalbank.kz/rss/rates_all.xml");
    for (const item of xml.match(/<item>[\s\S]*?<\/item>/g) || []) {
      const code = tag(item, "title").trim();
      if (!["USD", "EUR", "RUB"].includes(code)) continue;
      let quant = num(tag(item, "quant"));
      if (!(quant > 0)) quant = 1;
      const v = num(tag(item, "description")) / quant;
      const chg = (num(tag(item, "change")) || 0) / quant;
      if (!(v > 0)) continue;
      const prev = v - chg;
      out[`${code}/KZT`] = { n: `${code}/KZT`, c: "₸", v: round2(v), ch: prev > 0 ? round2((chg / prev) * 100) : 0 };
    }
  } catch (e) {
    console.error("quotes: nationalbank.kz", e.message);
  }

  // 2) Oil (only with an Alpha Vantage key)
  const key = (process.env.AV_KEY || "").trim();
  if (key) {
    for (const [fn, n] of [["BRENT", "Brent"], ["WTI", "WTI"]]) {
      try {
        const j = JSON.parse(await get(`https://www.alphavantage.co/query?function=${fn}&interval=daily&apikey=${encodeURIComponent(key)}`));
        const vals = (j.data || []).map((r) => Number(r.value)).filter((x) => Number.isFinite(x)).slice(0, 2);
        if (vals.length === 2 && vals[1] > 0)
          out[n] = { n, c: "$", v: round2(vals[0]), ch: round2(((vals[0] - vals[1]) / vals[1]) * 100) };
      } catch (e) {
        console.error("quotes: alphavantage", fn, e.message);
      }
    }
  }

  last = ORDER.filter((n) => out[n]).map((n) => out[n]);
  res.setHeader("Cache-Control", "public, max-age=0, s-maxage=10800, stale-while-revalidate=86400");
  res.status(200).json(last);
};
