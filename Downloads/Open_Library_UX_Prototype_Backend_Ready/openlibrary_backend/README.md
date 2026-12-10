# Open Library Telkom University – UX Prototype (Backend Ready)

This project connects the Stitch-exported HTML screens to a small Node.js API so the prototype can be used interactively and deployed as one web service.

## What is included

- The original Stitch HTML screens (desktop and mobile) with their design preserved.
- A Node.js backend using the built-in `http` module (no npm dependencies).
- Search API with basic relevance scoring across title, author, keywords, subject, and abstract.
- Demonstration typo corrections (`phyton`, `pyton`, `pyhton` → `python`).
- Keyword suggestions and related-term suggestions.
- Sorting by relevance, newest, and oldest.
- Filters for document type, year, and faculty.
- Document detail API and a downloadable sample PDF.
- Connected frontend interactions for search, filters, pagination, details, citation copy, PDF controls, and mobile menu.
- Render deployment configuration.

## Important data note

All records in `data/documents.json` and the PDF under `public/files/` are **sample/simulated prototype data**. They are not connected to the official Open Library catalog, do not represent verified collection availability, and should not be presented as official Telkom University holdings.

The prototype does not connect to Telkom University's SSO or private library systems. Login links are visual placeholders. To connect real catalog records or authentication, the university's authorized API access and credentials are required.

## Run locally

Requirements: Node.js 20 or later.

```bash
npm start
```

Open:

- Desktop homepage: http://localhost:3000/
- Mobile homepage: http://localhost:3000/mobile
- Smart search demo: http://localhost:3000/smart-search
- Desktop catalog: http://localhost:3000/search?q=Python
- Mobile catalog: http://localhost:3000/search/mobile?q=Python

Health check:

```bash
curl http://localhost:3000/api/health
```

Run the smoke tests while the server is running in another terminal:

```bash
npm test
```

The test script checks the health endpoint, keyword search, typo correction, suggestions, synonym matching, filtering, document details, page routes, and PDF download.

## API endpoints

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/health` | Service status |
| GET | `/api/search?q=python` | Search documents |
| GET | `/api/suggest?q=phyton` | Autocomplete / typo suggestions |
| GET | `/api/latest?limit=4` | Latest sample records |
| GET | `/api/facets` | Available types, years, faculties |
| GET | `/api/documents/:id` | Document details |
| GET | `/api/documents/:id/pdf` | Download sample PDF |
| POST | `/api/feedback` | Accepts a non-persistent 1–5 test rating |

Search supports query parameters:

- `q`: search text
- `sort`: `relevance`, `newest`, or `oldest`
- `types`: comma-separated values, e.g. `Jurnal,Skripsi`
- `year`: exact year, `2022` (2022 and earlier), or `all`
- `faculties`: comma-separated faculty names
- `page`: page number
- `limit`: page size (max 30)

Example:

```text
/api/search?q=analisis%20data&sort=newest&types=Buku,Jurnal&year=2024&page=1
```

## Deploy to Render

Deploy this as a **Node Web Service**, not as a static-only site, because the search and document APIs run in `server.js`.

1. Extract the ZIP and push the contents of this folder to a GitHub repository.
2. In Render, choose **New → Web Service** and connect the repository.
3. Use these settings:
   - Runtime: Node
   - Build command: `npm install` (there are no external dependencies)
   - Start command: `npm start`
   - Health check path: `/api/health`
4. Deploy. Render sets `PORT` automatically; the app listens on `0.0.0.0`.
5. Open the generated `onrender.com` URL.

The included `render.yaml` can also be used for Blueprint deployment.

## Deployment to Railway

1. Push this folder to GitHub.
2. Create a new Railway project from the repository.
3. Railway detects Node and runs `npm start` using the `start` script.
4. Generate a public domain in the service settings.

## Notes for extending to a real backend

This is a prototype backend with static sample records. If real catalog integration, admin editing, user accounts, saved lists, or persistent feedback are needed, connect an authorized database and API. Do not put SSO secrets or private university API credentials in frontend code.

## Prototype limitations

- This backend uses a JSON seed file as its sample catalog; it is suitable for this UX prototype but not a replacement for the university's production catalog database.
- Search ranking and typo correction are lightweight demonstration logic. They should be replaced or calibrated against approved catalog data before production use.
- SSO is not integrated. The visible SSO links are placeholders.
- The sample PDF is a generated demonstration document and does not contain a real university collection.
