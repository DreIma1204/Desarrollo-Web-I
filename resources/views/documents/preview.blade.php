<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>{{ $filename }} · Vista previa</title>
    @if ($mode === 'spreadsheet')
        <script
            src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"
            integrity="sha256-zAFRMKqFIefwiPiImOupSczcv7ON8L0Sm0S3Jzw6b0E="
            crossorigin="anonymous"
            referrerpolicy="no-referrer"
        ></script>
    @endif
    @if ($mode === 'docx')
        <script
            src="https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js"
            integrity="sha256-rMfkFFWoB2W1/Zx+4bgHim0WC7vKRVrq6FTeZclH1Z4="
            crossorigin="anonymous"
            referrerpolicy="no-referrer"
        ></script>
        <script
            src="https://cdn.jsdelivr.net/npm/docx-preview@0.3.6/dist/docx-preview.min.js"
            integrity="sha256-NXO42ZNEIxYELpXHgjOLUDsqfNVz0zbbiUuHeZydMJc="
            crossorigin="anonymous"
            referrerpolicy="no-referrer"
        ></script>
    @endif
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #eef0f3;
            color: #1f2937;
        }

        * { box-sizing: border-box; }

        html, body { width: 100%; height: 100%; margin: 0; }

        body { height: 100dvh; overflow: hidden; }

        .viewer { display: flex; flex-direction: column; height: 100%; }

        .toolbar {
            z-index: 2;
            display: flex;
            min-height: 64px;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 10px 20px;
            background: #20242b;
            color: #f9fafb;
            box-shadow: 0 2px 8px #11182733;
        }

        .file-details { min-width: 0; }

        .document-title {
            overflow: hidden;
            max-width: min(60vw, 780px);
            margin: 0;
            font-size: 15px;
            font-weight: 600;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .file-name {
            display: block;
            overflow: hidden;
            max-width: min(60vw, 780px);
            margin-top: 3px;
            color: #cbd5e1;
            font-size: 12px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .toolbar-actions { display: flex; flex-shrink: 0; align-items: center; gap: 8px; }

        .toolbar-button {
            display: inline-flex;
            min-height: 38px;
            align-items: center;
            justify-content: center;
            border: 1px solid #59616d;
            border-radius: 6px;
            padding: 0 13px;
            color: #f9fafb;
            background: transparent;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
        }

        .toolbar-button:hover { background: #343a44; }
        .toolbar-button:focus-visible { outline: 2px solid #93c5fd; outline-offset: 2px; }
        .toolbar-button.primary { border-color: #2563eb; background: #2563eb; }
        .toolbar-button.primary:hover { background: #1d4ed8; }

        .viewer-content { position: relative; flex: 1; min-height: 0; overflow: auto; }

        .pdf-frame { display: block; width: 100%; height: 100%; border: 0; background: #52565d; }

        .image-stage {
            display: grid;
            width: 100%;
            height: 100%;
            place-items: center;
            overflow: auto;
            padding: 20px;
            background: #52565d;
        }

        .image-stage img { display: block; max-width: 100%; max-height: 100%; object-fit: contain; }

        .docx-stage { padding: 24px; background: #e7e9ed; }
        .docx-page { display: flex; justify-content: center; min-height: 100%; }
        #docx-style-container { position: absolute; width: 0; height: 0; overflow: hidden; }
        #docx-container { width: 100%; }
        #docx-container .docx-wrapper {
            align-items: center;
            padding: 8px 0 0;
            background: transparent;
        }
        #docx-container .docx-wrapper > section.docx {
            max-width: 100%;
            margin: 0 auto 24px;
            box-shadow: 0 3px 14px #11182730;
        }

        .spreadsheet-stage { display: flex; flex-direction: column; background: #e7e9ed; }
        .sheet-status { margin: 18px; color: #4b5563; font-size: 14px; text-align: center; }
        .sheet-status.error { color: #991b1b; }
        .sheet-tabs {
            display: flex;
            flex-shrink: 0;
            gap: 4px;
            overflow-x: auto;
            border-bottom: 1px solid #d6dae1;
            padding: 8px 14px 0;
            background: #f8f9fb;
        }
        .sheet-tab {
            flex-shrink: 0;
            border: 1px solid transparent;
            border-bottom: 0;
            border-radius: 6px 6px 0 0;
            padding: 9px 14px;
            color: #4b5563;
            background: transparent;
            font-size: 13px;
            cursor: pointer;
        }
        .sheet-tab[aria-selected="true"] {
            border-color: #d6dae1;
            color: #1f2937;
            background: #fff;
            font-weight: 600;
        }
        .sheet-title { flex-shrink: 0; padding: 11px 16px; color: #374151; font-size: 13px; font-weight: 600; }
        .sheet-table-scroll { flex: 1; min-height: 0; overflow: auto; margin: 0 12px 12px; border: 1px solid #d1d5db; background: #fff; }
        .sheet-table { width: max-content; min-width: 100%; border-collapse: separate; border-spacing: 0; color: #1f2937; font-size: 13px; }
        .sheet-table th, .sheet-table td {
            min-width: 100px;
            max-width: 360px;
            border-right: 1px solid #d1d5db;
            border-bottom: 1px solid #d1d5db;
            padding: 8px 10px;
            overflow-wrap: anywhere;
            text-align: left;
            vertical-align: top;
        }
        .sheet-table th { position: sticky; top: 0; z-index: 1; background: #f3f4f6; font-weight: 600; }
        .sheet-notice { flex-shrink: 0; padding: 0 16px 10px; color: #6b7280; font-size: 12px; }

        .text-stage { overflow: auto; padding: 28px 20px; background: #e7e9ed; }
        .text-page {
            width: min(100%, 1050px);
            min-height: calc(100% - 4px);
            margin: 0 auto;
            border: 1px solid #d6dae1;
            border-radius: 8px;
            padding: 28px 34px;
            background: #fff;
            box-shadow: 0 3px 12px #11182714;
        }
        .text-page pre {
            margin: 0;
            overflow-wrap: anywhere;
            color: #1f2937;
            font: 14px/1.7 ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            white-space: pre-wrap;
        }

        .message-stage { display: grid; height: 100%; place-items: center; padding: 24px; }
        .message-card {
            width: min(100%, 520px);
            border: 1px solid #d9dde4;
            border-radius: 12px;
            padding: 28px;
            background: #fff;
            box-shadow: 0 8px 24px #11182712;
        }
        .message-card h2 { margin: 0; font-size: 19px; }
        .message-card p { margin: 10px 0 20px; color: #5b6472; font-size: 14px; line-height: 1.6; }
        .message-card .toolbar-button { border-color: #1d4ed8; background: #1d4ed8; }
        .loading-message { margin: 24px auto; color: #4b5563; text-align: center; }
        .loading-message.error { color: #991b1b; }

        @media (max-width: 640px) {
            .toolbar { min-height: 60px; gap: 8px; padding: 8px 10px; }
            .document-title, .file-name { max-width: 42vw; }
            .toolbar-actions { gap: 5px; }
            .toolbar-button { min-height: 36px; padding: 0 8px; font-size: 12px; }
            .docx-stage, .text-stage { padding: 12px 8px; }
            .text-page { padding: 20px 16px; }
        }
    </style>
</head>
<body>
    <div class="viewer">
        <header class="toolbar">
            <div class="file-details">
                <h1 class="document-title">{{ $documentTitle }} · v{{ $versionNumber }}</h1>
                <span class="file-name">{{ $filename }}</span>
            </div>
            <nav class="toolbar-actions" aria-label="Acciones de vista previa">
                <a class="toolbar-button primary" href="{{ $downloadUrl }}">Descargar original</a>
                <a class="toolbar-button" href="{{ $backUrl }}">Cerrar</a>
            </nav>
        </header>

        @switch($mode)
            @case('pdf')
                <main class="viewer-content">
                    <iframe class="pdf-frame" src="{{ $binaryUrl }}" title="Vista previa de {{ $filename }}"></iframe>
                </main>
                @break
            @case('image')
                <main class="viewer-content image-stage">
                    <img src="{{ $binaryUrl }}" alt="{{ $filename }}">
                </main>
                @break
            @case('docx')
                <main class="viewer-content docx-stage">
                    <div id="docx-status" class="loading-message" role="status" aria-live="polite">Cargando documento de Word…</div>
                    <div class="docx-page">
                        <div id="docx-style-container"></div>
                        <div id="docx-container"></div>
                    </div>
                </main>
                <script>
                    (async () => {
                        const status = document.getElementById('docx-status');
                        const container = document.getElementById('docx-container');

                        try {
                            if (!window.JSZip || !window.docx?.renderAsync) {
                                throw new Error('No se pudieron cargar las librerías del visor.');
                            }

                            const response = await fetch(@json($binaryUrl), { credentials: 'same-origin' });
                            if (!response.ok) {
                                throw new Error('No se pudo obtener el documento autorizado.');
                            }

                            await window.docx.renderAsync(
                                await response.arrayBuffer(),
                                container,
                                document.getElementById('docx-style-container'),
                                {
                                    inWrapper: true,
                                    ignoreWidth: false,
                                    ignoreHeight: false,
                                    breakPages: true,
                                    renderAltChunks: false
                                }
                            );
                            status.hidden = true;
                        } catch {
                            status.classList.add('error');
                            status.textContent = 'No fue posible renderizar este DOCX. Puedes descargar el archivo original.';
                        }
                    })();
                </script>
                @break
            @case('spreadsheet')
                <main class="viewer-content spreadsheet-stage">
                    <div id="spreadsheet-status" class="sheet-status" role="status" aria-live="polite">Cargando hojas de cálculo…</div>
                    <div id="spreadsheet-tabs" class="sheet-tabs" role="tablist" aria-label="Hojas de cálculo" hidden></div>
                    <div id="spreadsheet-sheet-title" class="sheet-title" hidden></div>
                    <div id="spreadsheet-table-scroll" class="sheet-table-scroll" hidden></div>
                    <p id="spreadsheet-notice" class="sheet-notice" hidden></p>
                </main>
                <script>
                    (async () => {
                        const status = document.getElementById('spreadsheet-status');
                        const tabs = document.getElementById('spreadsheet-tabs');
                        const sheetTitle = document.getElementById('spreadsheet-sheet-title');
                        const tableScroll = document.getElementById('spreadsheet-table-scroll');
                        const notice = document.getElementById('spreadsheet-notice');

                        const decodeCsv = (buffer) => {
                            const bytes = new Uint8Array(buffer);
                            try {
                                return new TextDecoder('utf-8', { fatal: true }).decode(bytes);
                            } catch {
                                return new TextDecoder('windows-1252').decode(bytes);
                            }
                        };

                        const renderSheet = (workbook, sheetName) => {
                            const worksheet = workbook.Sheets[sheetName];
                            if (!worksheet || !worksheet['!ref']) {
                                tableScroll.replaceChildren();
                                sheetTitle.textContent = sheetName;
                                notice.textContent = 'Esta hoja está vacía.';
                                notice.hidden = false;
                                return;
                            }

                            const sourceRange = XLSX.utils.decode_range(worksheet['!ref']);
                            const range = {
                                s: { r: sourceRange.s.r, c: sourceRange.s.c },
                                e: {
                                    r: Math.min(sourceRange.e.r, sourceRange.s.r + 1999),
                                    c: Math.min(sourceRange.e.c, sourceRange.s.c + 149)
                                }
                            };
                            const rows = XLSX.utils.sheet_to_json(worksheet, {
                                header: 1,
                                raw: false,
                                defval: '',
                                blankrows: false,
                                range: XLSX.utils.encode_range(range)
                            });
                            const table = document.createElement('table');
                            table.className = 'sheet-table';
                            const header = document.createElement('thead');
                            const body = document.createElement('tbody');

                            if (rows.length > 0) {
                                const headerRow = document.createElement('tr');
                                rows[0].forEach((value) => {
                                    const cell = document.createElement('th');
                                    cell.scope = 'col';
                                    cell.textContent = value == null ? '' : String(value);
                                    headerRow.appendChild(cell);
                                });
                                header.appendChild(headerRow);

                                rows.slice(1).forEach((row) => {
                                    const tableRow = document.createElement('tr');
                                    row.forEach((value) => {
                                        const cell = document.createElement('td');
                                        cell.textContent = value == null ? '' : String(value);
                                        tableRow.appendChild(cell);
                                    });
                                    body.appendChild(tableRow);
                                });
                            }

                            table.append(header, body);
                            tableScroll.replaceChildren(table);
                            tableScroll.hidden = false;
                            sheetTitle.textContent = sheetName;
                            sheetTitle.hidden = false;
                            const truncated = sourceRange.e.r > range.e.r || sourceRange.e.c > range.e.c;
                            notice.textContent = truncated
                                ? 'Vista limitada a 2,000 filas y 150 columnas por hoja.'
                                : '';
                            notice.hidden = !truncated;
                        };

                        try {
                            if (!window.XLSX) {
                                throw new Error('No se pudo cargar SheetJS.');
                            }

                            const response = await fetch(@json($binaryUrl), { credentials: 'same-origin' });
                            if (!response.ok) {
                                throw new Error('No se pudo obtener el archivo autorizado.');
                            }

                            const buffer = await response.arrayBuffer();
                            const isCsv = @json($extension === 'csv');
                            const workbook = isCsv
                                ? XLSX.read(decodeCsv(buffer), { type: 'string', raw: false })
                                : XLSX.read(buffer, { type: 'array', raw: false });
                            if (workbook.SheetNames.length === 0) {
                                throw new Error('El archivo no contiene hojas para mostrar.');
                            }

                            if (workbook.SheetNames.length > 1) {
                                workbook.SheetNames.forEach((sheetName, index) => {
                                    const tab = document.createElement('button');
                                    tab.className = 'sheet-tab';
                                    tab.type = 'button';
                                    tab.setAttribute('role', 'tab');
                                    tab.id = `sheet-tab-${index}`;
                                    tab.setAttribute('aria-selected', index === 0 ? 'true' : 'false');
                                    tab.textContent = sheetName;
                                    tab.addEventListener('click', () => {
                                        tabs.querySelectorAll('[role="tab"]').forEach((item) => {
                                            item.setAttribute('aria-selected', item === tab ? 'true' : 'false');
                                        });
                                        renderSheet(workbook, sheetName);
                                    });
                                    tabs.appendChild(tab);
                                });
                                tabs.hidden = false;
                            }

                            renderSheet(workbook, workbook.SheetNames[0]);
                            status.hidden = true;
                        } catch {
                            status.classList.add('error');
                            status.textContent = 'No fue posible leer esta hoja de cálculo. Puedes descargar el archivo original.';
                        }
                    })();
                </script>
                @break
            @case('text')
                <main class="viewer-content text-stage">
                    <article class="text-page" aria-label="Contenido del archivo">
                        @if ($previewText !== null)
                            <pre>{{ $previewText }}</pre>
                        @else
                            <p>No se pudo leer el contenido. Descarga el archivo original para abrirlo.</p>
                        @endif
                    </article>
                </main>
                @break
            @default
                <main class="viewer-content message-stage">
                    <section class="message-card">
                        <h2>Vista previa no disponible</h2>
                        <p>El archivo <strong>{{ $filename }}</strong> (.{{ strtoupper($extension) }}) no se puede mostrar en el navegador. Descarga el original para abrirlo con una aplicación compatible.</p>
                        @if ($extension === 'pptx')
                            <p>Para ver una presentación directamente en el navegador, sube también una versión en PDF.</p>
                        @endif
                        <a class="toolbar-button" href="{{ $downloadUrl }}">Descargar original</a>
                    </section>
                </main>
        @endswitch
    </div>
</body>
</html>
