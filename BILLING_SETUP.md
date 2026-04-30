# Bill/Invoice Generator (Node.js)

This project includes a Node.js service that generates a **PDF bill** with a **Trimurti Construction** header and an itemized list (items, qty, rate, amount, total).

## Files added
- `node-billing/server.js`
- `node-billing/package.json`

## Install & run
Open a terminal in `WTL Project/node-billing` and run:

```bash
npm install
npm start
```

The billing server runs at:
- `http://localhost:5050`

Health check:
- `http://localhost:5050/health`

## How it works in the website
After an order is placed successfully from `order.html`, a **Download Bill (PDF)** button appears.
Clicking it sends the order details to:
- `POST http://localhost:5050/api/bill/pdf`

and downloads the returned PDF.

## If bill download fails
- Make sure Node.js is installed.
- Make sure the billing server is running (`npm start`).
- Ensure port `5050` is free.

