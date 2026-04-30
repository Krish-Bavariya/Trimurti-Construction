const express = require("express");
const cors = require("cors");
const PDFDocument = require("pdfkit");

const app = express();
app.use(cors());
app.use(express.json({ limit: "1mb" }));

function inr(amount) {
  const n = Number(amount) || 0;
  return `₹${n.toLocaleString("en-IN", { maximumFractionDigits: 2 })}`;
}

function safeText(v) {
  if (v === null || v === undefined) return "";
  return String(v).replace(/\s+/g, " ").trim();
}

app.get("/health", (_req, res) => {
  res.json({ ok: true });
});

// POST /api/bill/pdf
// Body:
// {
//   orderId: "TRM-...",
//   customer: { name, email, phone, address },
//   items: [{ name, material, price, quantity }],
//   createdAt?: ISO string
// }
app.post("/api/bill/pdf", (req, res) => {
  try {
    const orderId = safeText(req.body?.orderId);
    const customer = req.body?.customer || {};
    const items = Array.isArray(req.body?.items) ? req.body.items : [];

    if (!orderId) {
      return res.status(400).json({ success: false, message: "Missing orderId" });
    }
    if (!items.length) {
      return res.status(400).json({ success: false, message: "No items provided" });
    }

    const doc = new PDFDocument({ size: "A4", margin: 40 });
    const filename = `Trimurti_Bill_${orderId}.pdf`;

    res.setHeader("Content-Type", "application/pdf");
    res.setHeader("Content-Disposition", `inline; filename="${filename}"`);

    doc.pipe(res);

    // Header
    doc
      .fontSize(20)
      .fillColor("#111827")
      .text("TRIMURTI CONSTRUCTION", { align: "center" });
    doc
      .moveDown(0.2)
      .fontSize(10)
      .fillColor("#6b7280")
      .text("Building Materials • Fast Delivery • Trusted Service", { align: "center" });

    doc.moveDown(1);

    doc
      .fontSize(12)
      .fillColor("#111827")
      .text(`Bill / Invoice`, { continued: true })
      .fillColor("#6b7280")
      .text(`  (Order ID: ${orderId})`);

    const createdAt = req.body?.createdAt ? new Date(req.body.createdAt) : new Date();
    doc
      .fontSize(10)
      .fillColor("#6b7280")
      .text(`Date: ${isNaN(createdAt.getTime()) ? new Date().toLocaleString() : createdAt.toLocaleString()}`);

    doc.moveDown(0.8);

    // Customer box
    const boxTop = doc.y;
    const left = 40;
    const right = 555;
    const boxHeight = 90;
    doc
      .roundedRect(left, boxTop, right - left, boxHeight, 10)
      .fillOpacity(0.06)
      .fillAndStroke("#111827", "#e5e7eb")
      .fillOpacity(1);

    doc
      .fillColor("#111827")
      .fontSize(11)
      .text("Billed To", left + 14, boxTop + 12);

    doc
      .fillColor("#111827")
      .fontSize(10)
      .text(safeText(customer.name), left + 14, boxTop + 30, { width: 240 });
    doc
      .fillColor("#6b7280")
      .fontSize(9)
      .text(safeText(customer.email), left + 14, boxTop + 46, { width: 240 });
    doc
      .fillColor("#6b7280")
      .fontSize(9)
      .text(safeText(customer.phone), left + 14, boxTop + 60, { width: 240 });

    doc
      .fillColor("#111827")
      .fontSize(11)
      .text("Delivery Address", left + 280, boxTop + 12);
    doc
      .fillColor("#6b7280")
      .fontSize(9)
      .text(safeText(customer.address), left + 280, boxTop + 30, { width: 255, height: 60 });

    doc.moveDown(6);

    // Items table
    doc.fontSize(11).fillColor("#111827").text("Items", { underline: false });
    doc.moveDown(0.5);

    const tableTop = doc.y;
    const colX = {
      item: 40,
      qty: 360,
      rate: 420,
      amount: 500,
    };

    doc
      .fontSize(9)
      .fillColor("#6b7280")
      .text("Item", colX.item, tableTop)
      .text("Qty", colX.qty, tableTop, { width: 40, align: "right" })
      .text("Rate", colX.rate, tableTop, { width: 60, align: "right" })
      .text("Amount", colX.amount, tableTop, { width: 70, align: "right" });

    doc
      .moveTo(40, tableTop + 14)
      .lineTo(555, tableTop + 14)
      .strokeColor("#e5e7eb")
      .stroke();

    let y = tableTop + 22;
    let total = 0;

    for (const raw of items) {
      const name = safeText(raw.name || raw.material || "Item");
      const qty = Math.max(0, parseInt(raw.quantity, 10) || 0);
      const rate = Number(raw.price) || 0;
      const amount = rate * qty;
      total += amount;

      doc
        .fontSize(10)
        .fillColor("#111827")
        .text(name, colX.item, y, { width: 300 });
      doc
        .fontSize(10)
        .fillColor("#111827")
        .text(String(qty), colX.qty, y, { width: 40, align: "right" });
      doc
        .fontSize(10)
        .fillColor("#111827")
        .text(inr(rate), colX.rate, y, { width: 60, align: "right" });
      doc
        .fontSize(10)
        .fillColor("#111827")
        .text(inr(amount), colX.amount, y, { width: 70, align: "right" });

      y += 18;
      if (y > 720) {
        doc.addPage();
        y = 60;
      }
    }

    // Total
    doc
      .moveTo(40, y + 8)
      .lineTo(555, y + 8)
      .strokeColor("#e5e7eb")
      .stroke();

    doc
      .fontSize(12)
      .fillColor("#111827")
      .text("Total", colX.rate, y + 16, { width: 60, align: "right" })
      .text(inr(total), colX.amount, y + 16, { width: 70, align: "right" });

    doc.moveDown(3);
    doc
      .fontSize(9)
      .fillColor("#6b7280")
      .text("Thank you for your order!", { align: "center" });
    doc
      .fontSize(8)
      .fillColor("#9ca3af")
      .text("This bill is system-generated.", { align: "center" });

    doc.end();
  } catch (err) {
    res.status(500).json({ success: false, message: "Failed to generate bill" });
  }
});

const PORT = process.env.PORT || 5050;
app.listen(PORT, () => {
  console.log(`Billing server running on http://localhost:${PORT}`);
});

