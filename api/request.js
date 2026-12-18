// Vercel version of api/request.php: «Подбор решения» form -> e-mail over SMTP (Mail.ru by default).
// Settings come from Vercel environment variables (Project -> Settings -> Environment Variables):
//   MAIL_TO     where requests go (one or more addresses, comma separated)
//   SMTP_USER   mailbox the site sends from (e.g. office@globaloilgas.kz)
//   SMTP_PASS   Mail.ru app password (Settings -> Security -> Passwords for external apps)
//   SMTP_HOST   optional, default smtp.mail.ru
//   SMTP_PORT   optional, default 465 (SSL); use 587 for STARTTLS
//   FROM_NAME   optional, default «Сайт Global Oil & Gas»
const nodemailer = require("nodemailer");

const recent = new Map(); // simple flood guard per instance: one request per IP every 20 s

const clean = (v, max) =>
  (typeof v === "string" ? v : "").replace(/[\r\0]/g, "").slice(0, max);
const oneLine = (v, max) => clean(v, max).replace(/[\n\t]+/g, " ").trim();
const isEmail = (s) => /^[^\s@<>,;"]+@[^\s@<>,;"]+\.[^\s@<>,;"]+$/.test(s);

module.exports = async (req, res) => {
  res.setHeader("Cache-Control", "no-store");
  if (req.method !== "POST") return res.status(405).json({ ok: false });

  let d = req.body;
  if (typeof d === "string") {
    try { d = JSON.parse(d); } catch { d = null; }
  }
  if (!d || typeof d !== "object") return res.status(400).json({ ok: false });

  const ip = String(req.headers["x-forwarded-for"] || "").split(",")[0].trim();
  const now = Date.now();
  if (ip && now - (recent.get(ip) || 0) < 20000) return res.status(429).json({ ok: false, err: "wait" });
  recent.set(ip, now);
  if (recent.size > 5000) recent.clear();

  const subject = oneLine(d.subject, 300) || "Запрос с сайта";
  const text = clean(d.text, 60000);
  const name = oneLine(d.name, 200);
  const email = clean(d.email, 200).trim();
  const host = String(req.headers.host || "globaloilgas.kz").replace(/[^a-z0-9.\-]/gi, "");
  const when = new Intl.DateTimeFormat("ru-RU", {
    timeZone: "Asia/Aqtau", day: "2-digit", month: "2-digit", year: "numeric", hour: "2-digit", minute: "2-digit",
  }).format(new Date()).replace(",", "");
  const body = `${text}\n\n--\nОтправлено с сайта ${host}, ${when} (Актау)\n`;

  const to = String(process.env.MAIL_TO || "").split(/[,;\s]+/).filter(isEmail);
  const user = process.env.SMTP_USER || "";
  const pass = process.env.SMTP_PASS || "";
  if (!to.length || !user || !pass) {
    console.error("request: MAIL_TO / SMTP_USER / SMTP_PASS not set");
    return res.status(200).json({ ok: false });
  }

  const port = Number(process.env.SMTP_PORT || 465);
  const transport = nodemailer.createTransport({
    host: process.env.SMTP_HOST || "smtp.mail.ru",
    port,
    secure: port === 465,
    auth: { user, pass },
  });

  try {
    await transport.sendMail({
      from: { name: process.env.FROM_NAME || "Сайт Global Oil & Gas", address: user },
      to,
      subject,
      text: body,
      replyTo: isEmail(email) ? (name ? { name, address: email } : email) : undefined,
    });
    // a copy of every request stays in the Vercel logs (there is no disk to save files to)
    console.log(`request from ${ip}: ${subject}\n${body}`);
    return res.status(200).json({ ok: true });
  } catch (e) {
    console.error("request: SMTP error", e && e.message);
    return res.status(200).json({ ok: false });
  }
};
