<script>
window.MontanoPdf = (() => {
    const BASE_RATE = 6.96;
    const DEFAULTS = {
        companyName: 'MONTAÑO TRACTOR PARTES Y SERVICIOS',
        address: 'AV. BLANCO GALINDO - KM6 URBANIZACIÓN SAUSALITO',
        phone: '70748998 - 71438265',
        website: 'www.montanotractor.com',
    };

    let cachedAssets = null;
    let preloadPromise = null;

    const UNIDADES = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE'];
    const DECENAS_ESPECIALES = ['DIEZ', 'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISEIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE'];
    const VEINTIS = ['VEINTE', 'VEINTIUN', 'VEINTIDOS', 'VEINTITRES', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISEIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];
    const DECENAS = ['', '', 'VEINTE', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    const CENTENAS = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    function convertirGrupo(n) {
        if (n === 0) return '';
        if (n === 100) return 'CIEN';
        const c = Math.floor(n / 100);
        const resto = n % 100;
        let texto = CENTENAS[c] ? CENTENAS[c] + (resto > 0 ? ' ' : '') : '';
        if (resto === 0) return texto;
        if (resto < 10) return texto + UNIDADES[resto];
        if (resto < 20) return texto + DECENAS_ESPECIALES[resto - 10];
        if (resto < 30) return texto + VEINTIS[resto - 20];
        const d = Math.floor(resto / 10);
        const u = resto % 10;
        texto += DECENAS[d];
        if (u > 0) texto += ` Y ${UNIDADES[u]}`;
        return texto;
    }

    function convertirEntero(n) {
        if (n === 0) return 'CERO';
        const millones = Math.floor(n / 1000000);
        const miles = Math.floor((n % 1000000) / 1000);
        const cientos = n % 1000;
        const partes = [];
        if (millones > 0) partes.push(millones === 1 ? 'UN MILLON' : `${convertirGrupo(millones)} MILLONES`);
        if (miles > 0) partes.push(miles === 1 ? 'MIL' : `${convertirGrupo(miles)} MIL`);
        if (cientos > 0) partes.push(convertirGrupo(cientos));
        return partes.join(' ').trim();
    }

    function numeroALetrasBolivianos(amount) {
        const safe = Math.max(0, Number(amount || 0));
        const entero = Math.floor(safe);
        const centavos = Math.round((safe - entero) * 100);
        const enteroAjustado = centavos === 100 ? entero + 1 : entero;
        const centavosFinal = centavos === 100 ? 0 : centavos;
        const cc = String(centavosFinal).padStart(2, '0');
        const letras = enteroAjustado === 1 ? 'UN' : convertirEntero(enteroAjustado);
        const moneda = enteroAjustado === 1 ? 'BOLIVIANO' : 'BOLIVIANOS';
        return `${letras} ${cc}/100 ${moneda}`;
    }

    function computeRateAdjustedPrice(basePrice, rate, mode = 'direct', baseRate = BASE_RATE) {
        const safeBase = Math.max(0, Number(basePrice || 0));
        const safeRateBase = baseRate > 0 ? baseRate : BASE_RATE;
        if (!Number.isFinite(rate) || rate <= 0) return Number((safeBase * safeRateBase).toFixed(2));
        let factor = rate;
        if (mode === 'proportional') factor = rate / safeRateBase;
        else if (mode === 'inverse') factor = safeRateBase / rate;
        else factor = rate;
        return Math.max(0, Number((safeBase * factor).toFixed(2)));
    }

    async function fetchAsDataUrl(url) {
        try {
            const res = await fetch(url);
            if (!res.ok) return null;
            const blob = await res.blob();
            return await new Promise((resolve) => {
                const reader = new FileReader();
                reader.onloadend = () => resolve(typeof reader.result === 'string' ? reader.result : null);
                reader.onerror = () => resolve(null);
                reader.readAsDataURL(blob);
            });
        } catch {
            return null;
        }
    }

    async function preloadAssets() {
        if (cachedAssets) return cachedAssets;
        if (preloadPromise) return preloadPromise;
        preloadPromise = (async () => {
            const urls = window.ASSET_URLS || {};
            const [montanoLogo, fiatagriLogo, brandsStrip] = await Promise.all([
                urls.montanoLogo ? fetchAsDataUrl(urls.montanoLogo) : null,
                urls.fiatagriLogo ? fetchAsDataUrl(urls.fiatagriLogo) : null,
                urls.brandsStrip ? fetchAsDataUrl(urls.brandsStrip) : null,
            ]);
            cachedAssets = { montanoLogo, fiatagriLogo, brandsStrip };
            return cachedAssets;
        })();
        return preloadPromise;
    }

    function drawFallbackTractorHeader(doc, x, y) {
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(10.5);
        doc.setTextColor(25, 25, 25);
        doc.text('MONTAÑO', x + 19, y + 4, { align: 'center' });
        doc.setFillColor(45, 45, 45);
        doc.rect(x + 9, y + 10, 15, 5.5, 'F');
        doc.rect(x + 11.5, y + 7, 1.4, 3.2, 'F');
        doc.setLineWidth(0.9);
        doc.rect(x + 19.5, y + 6.5, 6.5, 5.5);
        doc.circle(x + 23.5, y + 16, 4.2, 'F');
        doc.circle(x + 11.5, y + 17.5, 2.5, 'F');
        doc.setFontSize(11);
        doc.setTextColor(55, 55, 55);
        doc.text('TRACTOR', x + 19, y + 24.5, { align: 'center' });
        doc.setFontSize(6.5);
        doc.setTextColor(185, 28, 28);
        doc.text('PARTES Y SERVICIOS', x + 19, y + 28, { align: 'center' });
    }

    function drawFooterIcons(doc, cx, addrY, phoneY, webY, addrW, phoneW, webW) {
        const pinX = cx - addrW / 2 - 4.2;
        doc.setDrawColor(35, 35, 35);
        doc.setLineWidth(0.35);
        doc.circle(pinX, addrY - 1.4, 1.3, 'S');
        doc.line(pinX - 1.0, addrY - 0.6, pinX, addrY + 1.0);
        doc.line(pinX + 1.0, addrY - 0.6, pinX, addrY + 1.0);

        const waX = cx - phoneW / 2 - 4.5;
        doc.setFillColor(37, 211, 102);
        doc.circle(waX, phoneY - 0.9, 1.8, 'F');
        doc.setDrawColor(255, 255, 255);
        doc.setLineWidth(0.35);
        doc.circle(waX, phoneY - 0.9, 0.85, 'S');
        doc.line(waX - 0.3, phoneY - 0.5, waX + 0.35, phoneY - 1.15);

        const wbX = cx - webW / 2 - 4.5;
        doc.setDrawColor(90, 90, 90);
        doc.setLineWidth(0.3);
        doc.rect(wbX - 1.6, webY - 2.3, 3.2, 2.6, 'S');
        doc.line(wbX - 1.6, webY - 1.4, wbX + 1.6, webY - 1.4);
    }

    async function buildDoc(data) {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'letter' });
        const assets = await preloadAssets();
        const pageWidth = doc.internal.pageSize.getWidth();
        const pageHeight = doc.internal.pageSize.getHeight();
        const marginX = 13;
        const contentWidth = pageWidth - marginX * 2;

        const companyAddress = (data.companyAddress || DEFAULTS.address).toUpperCase();
        const companyPhone = data.companyPhone || DEFAULTS.phone;
        const companyWebsite = data.companyWebsite || DEFAULTS.website;

        // Encabezado
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(26);
        doc.setTextColor(15, 15, 15);
        doc.text('COTIZACIÓN', pageWidth / 2 - 12, 31, { align: 'center' });

        doc.setDrawColor(40, 40, 40);
        doc.setLineWidth(0.35);
        doc.roundedRect(156, 13, 47, 19, 2.5, 2.5, 'S');
        doc.setFontSize(9.5);
        doc.text(`N° COTIZACIÓN : ${data.quoteNumber}`, 179.5, 24, { align: 'center' });

        // Cuadro de Cliente + Logo MONTAÑO
        const custBoxX = marginX;
        const custBoxY = 44;
        const custBoxW = 141;
        const custBoxH = 26;
        doc.roundedRect(custBoxX, custBoxY, custBoxW, custBoxH, 2.5, 2.5, 'S');

        doc.setFontSize(8);
        const leftLabels = [
            ['Cliente:', (data.customerName || 'CLIENTE GENERAL').toUpperCase(), custBoxY + 5.5],
            ['Código Cliente:', data.customerCode || 'S/N', custBoxY + 10.5],
            ['NIT/C.I. R.S.:', data.customerNit || 'S/N', custBoxY + 17.5],
            ['Cel-Tel:', data.customerPhone || 'S/N', custBoxY + 22.5],
        ];
        leftLabels.forEach(([label, val, ly]) => {
            doc.setFont('helvetica', 'bold');
            doc.setTextColor(20, 20, 20);
            doc.text(label, custBoxX + 3, ly);
            doc.setFont('helvetica', 'normal');
            doc.text(doc.splitTextToSize(val, 52)[0] || '', custBoxX + 29, ly);
        });

        const rightColX = custBoxX + 83;
        doc.setFont('helvetica', 'bold');
        doc.text('Fecha:', rightColX, custBoxY + 5.5);
        doc.setFont('helvetica', 'normal');
        doc.text(data.dateFormatted || new Date().toLocaleDateString('es-BO'), rightColX + 18, custBoxY + 5.5);

        doc.setFont('helvetica', 'bold');
        doc.text('Dirección /', rightColX, custBoxY + 10.5);
        doc.text('Ciudad:', rightColX, custBoxY + 14.2);
        doc.setFont('helvetica', 'normal');
        const addrLines = doc.splitTextToSize((data.customerAddress || 'SANTA CRUZ / BOLIVIA').toUpperCase(), 38);
        doc.text(addrLines[0] || '', rightColX + 18, custBoxY + 10.5);
        if (addrLines[1]) doc.text(addrLines[1], rightColX + 18, custBoxY + 14.2);

        doc.setFont('helvetica', 'bold');
        doc.text('Correo:', rightColX, custBoxY + 18.2);
        doc.setFont('helvetica', 'normal');
        doc.text(doc.splitTextToSize(data.customerEmail || 'S/N', 38)[0] || 'S/N', rightColX + 18, custBoxY + 18.2);

        doc.setFont('helvetica', 'bold');
        doc.text('Vendedor:', rightColX, custBoxY + 22.8);
        doc.setFont('helvetica', 'normal');
        doc.text(doc.splitTextToSize(data.sellerName || 'Ventas Mostrador', 38)[0] || '', rightColX + 18, custBoxY + 22.8);

        if (assets.montanoLogo) {
            doc.addImage(assets.montanoLogo, 'PNG', 161.5, 40.5, 36, 32.6);
        } else {
            drawFallbackTractorHeader(doc, 160, 41);
        }

        // Salutación
        const salY = 74.5;
        doc.roundedRect(marginX, salY, contentWidth, 9.5, 2, 2, 'S');
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(8.2);
        doc.text('De nuestras consideraciones:', marginX + 2.5, salY + 4);
        doc.setFont('helvetica', 'normal');
        doc.text('A continuación presentamos nuestra oferta para la provisión de los siguientes repuestos:', marginX + 2.5, salY + 8);

        // Tabla DETALLE DE COTIZACIÓN (en Bolivianos Bs, sin mostrar tipo de cambio)
        const tableRows = (data.items || []).map((item, idx) => [
            String(idx + 1),
            item.code || '-',
            Number.isInteger(Number(item.quantity)) ? String(item.quantity) : Number(item.quantity).toFixed(2),
            String(item.description || '').toUpperCase(),
            Number(item.unitPrice || 0).toFixed(2),
            Number(item.subtotal || 0).toFixed(2),
        ]);
        while (tableRows.length < 5) {
            tableRows.push([String(tableRows.length + 1), '', '', '', '', '']);
        }

        const autoTableOpts = {
            startY: 86.5,
            margin: { left: marginX, right: marginX },
            head: [
                [{
                    content: 'DETALLE DE COTIZACIÓN',
                    colSpan: 6,
                    styles: { fillColor: [75, 75, 75], textColor: [255, 255, 255], halign: 'center', fontStyle: 'bold', fontSize: 8.8, cellPadding: 1.8 },
                }],
                ['ITEM', 'CÓDIGO', 'CANTIDAD', 'DESCRIPCIÓN', 'PRECIO (Bs)', 'TOTAL Bs'],
            ],
            body: tableRows,
            theme: 'grid',
            styles: { font: 'helvetica', fontSize: 8, textColor: [20, 20, 20], lineColor: [30, 30, 30], lineWidth: 0.25, cellPadding: { top: 1.5, right: 2, bottom: 1.5, left: 2 }, valign: 'middle' },
            headStyles: { fillColor: [205, 205, 205], textColor: [15, 15, 15], fontStyle: 'bold', halign: 'center', fontSize: 8 },
            columnStyles: {
                0: { cellWidth: 16, halign: 'center' },
                1: { cellWidth: 23, halign: 'center' },
                2: { cellWidth: 22, halign: 'center' },
                3: { cellWidth: 'auto', halign: 'left' },
                4: { cellWidth: 24, halign: 'right' },
                5: { cellWidth: 25, halign: 'right' },
            },
        };

        if (typeof doc.autoTable === 'function') doc.autoTable(autoTableOpts);
        else if (window.jspdf && typeof window.jspdf.autoTable === 'function') window.jspdf.autoTable(doc, autoTableOpts);

        const finalTableY = (doc.lastAutoTable && doc.lastAutoTable.finalY) || 130;
        let cursorY = finalTableY + 4.5;
        if (cursorY > pageHeight - 95) {
            doc.addPage();
            cursorY = 20;
        }

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(7.8);
        doc.setTextColor(30, 30, 30);
        const obsLines = doc.splitTextToSize(`Obs: ${data.observations || 'SIN OBSERVACIONES'}`, 112);
        doc.text(obsLines, marginX, cursorY);

        // Totales derecha
        const totalsX = 129;
        const totalsY = finalTableY + 2.5;
        const labelW = 48;
        const valW = 26;
        const rowH = 6.2;
        const totalsRows = [
            { label: 'SUBTOTAL Bs', value: Number(data.subtotal || 0).toFixed(2), bg: [232, 232, 232] },
            { label: 'DESCUENTO Bs', value: Number(data.discount || 0).toFixed(2), bg: [224, 224, 224] },
            { label: 'TOTAL Bs', value: Number(data.total || 0).toFixed(2), bg: [204, 204, 204] },
            { label: 'PAGADO Bs', value: Number(data.paidAmount || 0).toFixed(2), bg: [252, 240, 204] },
            { label: 'SALDO Bs', value: Number(data.balanceAmount || 0).toFixed(2), bg: [207, 236, 244] },
        ];
        totalsRows.forEach((tr, i) => {
            const ry = totalsY + i * rowH;
            doc.setFillColor(tr.bg[0], tr.bg[1], tr.bg[2]);
            doc.setDrawColor(60, 60, 60);
            doc.setLineWidth(0.25);
            doc.rect(totalsX, ry, labelW + valW, rowH, 'FD');
            doc.setFont('helvetica', 'bold');
            doc.setFontSize(8);
            doc.setTextColor(25, 25, 25);
            doc.text(tr.label, totalsX + labelW - 2, ry + 4.3, { align: 'right' });
            doc.text(tr.value, totalsX + labelW + valW - 2, ry + 4.3, { align: 'right' });
        });

        // Metadatos izquierda
        const leftMetaY = totalsY + 22;
        const leftLineW = 78;
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(7.8);
        doc.setTextColor(20, 20, 20);
        const sonLines = doc.splitTextToSize(`SON: ${numeroALetrasBolivianos(data.total)}`, 110);
        doc.text(sonLines, marginX, leftMetaY);

        let metaY = leftMetaY + Math.max(sonLines.length * 3.8, 5) + 2;
        doc.text('MODELO DEL TRACTOR', marginX, metaY);
        doc.setFont('helvetica', 'normal');
        doc.text((data.tractorModel || 'REPUESTOS').toUpperCase(), marginX + 1.5, metaY + 4.2);
        doc.setDrawColor(40, 40, 40);
        doc.setLineWidth(0.3);
        doc.line(marginX, metaY + 5.6, marginX + leftLineW, metaY + 5.6);

        metaY += 10.5;
        doc.setFont('helvetica', 'bold');
        doc.text('CONDICIONES DE VENTA (STOCK O PEDIDO)', marginX, metaY);
        doc.setFont('helvetica', 'normal');
        doc.text(data.saleCondition || 'Stock', marginX + 1.5, metaY + 4.2);
        doc.line(marginX, metaY + 5.6, marginX + leftLineW, metaY + 5.6);

        metaY += 10.5;
        doc.setFont('helvetica', 'bold');
        doc.setTextColor(195, 25, 25);
        doc.text('TIEMPO DE VALIDEZ', marginX, metaY);
        doc.setFont('helvetica', 'normal');
        doc.text(data.validityLabel || '7 días', marginX + 1.5, metaY + 4.2);
        doc.setDrawColor(195, 25, 25);
        doc.line(marginX, metaY + 5.6, marginX + leftLineW, metaY + 5.6);

        metaY += 10;
        doc.setFont('helvetica', 'bold');
        doc.setFontSize(6.8);
        doc.setTextColor(35, 35, 35);
        doc.text('*PRECIOS SUJETOS A CAMBIO SIN PREVIO AVISO*', marginX, metaY);

        // Logo FIATAGRI + contacto
        const rightLogoY = totalsY + totalsRows.length * rowH + 5;
        const cx = totalsX + 37;
        if (assets.fiatagriLogo) {
            doc.addImage(assets.fiatagriLogo, 'PNG', cx - 12.75, rightLogoY, 25.5, 15.2);
        } else {
            doc.setFont('times', 'bold');
            doc.setFontSize(12);
            doc.setTextColor(125, 62, 52);
            doc.text('FIATAGRI', cx, rightLogoY + 12, { align: 'center' });
        }

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(6.8);
        doc.setTextColor(35, 35, 35);
        const addrY = rightLogoY + 21;
        const phoneY = addrY + 4.8;
        const webY = phoneY + 4.8;
        doc.text(companyAddress, cx + 2, addrY, { align: 'center' });
        doc.text(companyPhone, cx + 2, phoneY, { align: 'center' });
        doc.text(companyWebsite, cx + 2, webY, { align: 'center' });
        drawFooterIcons(doc, cx + 2, addrY, phoneY, webY, doc.getTextWidth(companyAddress), doc.getTextWidth(companyPhone), doc.getTextWidth(companyWebsite));

        if (assets.brandsStrip) {
            doc.addImage(assets.brandsStrip, 'PNG', 15, pageHeight - 23.5, pageWidth - 30, 12.8);
        }

        return doc;
    }

    function filenameFor(quoteNumber) {
        return `Cotizacion_${String(quoteNumber || '11505').replace(/[^a-zA-Z0-9_-]/g, '')}.pdf`;
    }

    async function download(data) {
        const doc = await buildDoc(data);
        const name = filenameFor(data.quoteNumber);
        doc.save(name);
        return name;
    }

    async function openPdf(data) {
        const doc = await buildDoc(data);
        const blob = doc.output('blob');
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
    }

    async function shareWhatsApp(data, phone) {
        const doc = await buildDoc(data);
        const name = filenameFor(data.quoteNumber);
        const blob = doc.output('blob');
        const file = new File([blob], name, { type: 'application/pdf' });

        if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
            try {
                await navigator.share({
                    files: [file],
                    title: `Cotización N° ${data.quoteNumber}`,
                    text: `Cotización N° ${data.quoteNumber} - MONTAÑO TRACTOR PARTES Y SERVICIOS (Bs ${Number(data.total || 0).toFixed(2)})`,
                });
                return { mode: 'native_share', filename: name };
            } catch (e) {
                if (e && e.name === 'AbortError') return { mode: 'native_share', filename: name };
            }
        }

        const url = URL.createObjectURL(blob);
        const dl = document.createElement('a');
        dl.href = url;
        dl.download = name;
        document.body.appendChild(dl);
        dl.click();
        document.body.removeChild(dl);
        setTimeout(() => URL.revokeObjectURL(url), 4000);

        const clean = String(phone || '').replace(/\D/g, '');
        const target = clean.length === 8 ? `591${clean}` : clean;
        const msg = encodeURIComponent(`Estimado(a) ${data.customerName || 'Cliente'}, adjunto la Cotización N° ${data.quoteNumber} en formato PDF (Total: Bs ${Number(data.total || 0).toFixed(2)}).`);
        const waUrl = target ? `https://wa.me/${target}?text=${msg}` : `https://wa.me/?text=${msg}`;
        const a = document.createElement('a');
        a.href = waUrl;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        return { mode: 'download_and_wa', filename: name };
    }

    return {
        BASE_RATE,
        DEFAULTS,
        numeroALetrasBolivianos,
        numeroALetrasDolares: numeroALetrasBolivianos,
        computeRateAdjustedPrice,
        preloadAssets,
        download,
        openPdf,
        shareWhatsApp,
    };
})();
</script>
