(function () {
    const buttons = document.querySelectorAll('[data-hgr1-pdf]');
    const progressPanel = document.getElementById('hgr1-pdf-progress');
    const millimetersToPoints = 72 / 25.4;
    const largeReportPageCount = 30;
    let exporting = false;

    function yieldToBrowser() {
        return new Promise(resolve => setTimeout(resolve, 0));
    }

    function updateProgress(panels, message, total, completed) {
        for (const panel of panels) {
            panel.querySelector('[role="status"]').textContent = message;
            const progress = panel.querySelector('progress');
            progress.max = total;
            if (completed === undefined) {
                progress.removeAttribute('value');
            } else {
                progress.value = completed;
            }
            panel.hidden = false;
        }
    }

    function measureMatrixBadges(sheet) {
        const page = sheet.getBoundingClientRect();
        const badges = [...sheet.querySelectorAll('.matrix-table .badge')];
        const labels = badges.map(element => {
            const style = sheet.ownerDocument.defaultView.getComputedStyle(element);
            const bounds = element.getBoundingClientRect();
            return {
                text: element.textContent.trim(),
                x: bounds.left - page.left + bounds.width / 2,
                y: bounds.top - page.top + bounds.height / 2,
                font: `${style.fontWeight} ${style.fontSize} ${style.fontFamily}`,
                color: style.color
            };
        });
        badges.forEach(element => element.style.setProperty('color', 'transparent', 'important'));
        return labels;
    }

    function drawMatrixBadgeLabels(canvas, scale, labels) {
        const context = canvas.getContext('2d');
        context.save();
        context.setTransform(scale, 0, 0, scale, 0, 0);
        context.textAlign = 'center';
        context.textBaseline = 'alphabetic';
        for (const { text, x, y, font, color } of labels) {
            context.font = font;
            context.fillStyle = color;
            // Use the actual glyph bounds because the page renderer's estimated
            // baseline can place the text below the bottom of a short badge.
            const metrics = context.measureText(text);
            const baseline = y + (metrics.actualBoundingBoxAscent - metrics.actualBoundingBoxDescent) / 2;
            context.fillText(text, x, baseline);
        }
        context.restore();
    }

    async function createPdf(sheets, panels) {
        updateProgress(panels, `Preparing ${sheets.length} ${sheets.length === 1 ? 'page' : 'pages'} for PDF...`, sheets.length, 0);
        await yieldToBrowser();
        await document.fonts?.ready;

        const pdf = await PDFLib.PDFDocument.create();
        pdf.setTitle('HGR1 - Training Related Reports');
        pdf.catalog.getOrCreateViewerPreferences().setPrintScaling(PDFLib.PrintScaling.None);
        const isLargeReport = sheets.length >= largeReportPageCount;
        const imageType = isLargeReport ? 'image/jpeg' : 'image/png';
        const scale = isLargeReport ? 2 : 3;

        for (const [index, sheet] of sheets.entries()) {
            updateProgress(panels, `Rendering page ${index + 1} of ${sheets.length}...`, sheets.length, index);
            await yieldToBrowser();
            const landscape = sheet.classList.contains('landscape-mode');
            const width = (landscape ? 297 : 210) * millimetersToPoints;
            const height = (landscape ? 210 : 297) * millimetersToPoints;
            let badgeLabels = [];
            const canvas = await html2canvas(sheet, {
                backgroundColor: '#ffffff',
                scale,
                scrollX: 0,
                scrollY: 0,
                logging: false,
                ignoreElements: element => element !== sheet && element.matches('.a4-document-page, iframe'),
                onclone: (clonedDocument, clonedSheet) => {
                    clonedDocument.body.replaceChildren(clonedSheet);
                    clonedSheet.style.setProperty('margin', '0', 'important');
                    clonedSheet.style.setProperty('box-shadow', 'none', 'important');
                    clonedSheet.style.setProperty('border-radius', '0', 'important');
                    if (clonedSheet.classList.contains('ojt-department-report')) {
                        badgeLabels = measureMatrixBadges(clonedSheet);
                    }
                }
            });
            if (badgeLabels.length) drawMatrixBadgeLabels(canvas, scale, badgeLabels);
            const pageImage = await new Promise(resolve => canvas.toBlob(resolve, imageType, 0.94));
            canvas.width = canvas.height = 0;
            if (!pageImage) throw new Error('Could not encode the report page.');
            const imageBytes = await pageImage.arrayBuffer();
            const image = pageImage.type === 'image/jpeg'
                ? await pdf.embedJpg(imageBytes)
                : await pdf.embedPng(imageBytes);

            const page = pdf.addPage([width, height]);
            const size = image.scaleToFit(width, height);
            page.drawImage(image, { ...size, x: (width - size.width) / 2, y: height - size.height });
            await image.embed();
        }

        updateProgress(panels, `Finalizing PDF (${sheets.length} ${sheets.length === 1 ? 'page' : 'pages'})...`, sheets.length);
        await yieldToBrowser();
        return new Blob([await pdf.save()], { type: 'application/pdf' });
    }

    for (const button of buttons) {
        button.addEventListener('click', async () => {
            if (exporting) return;
            const sheets = document.querySelectorAll('#report-pages-container > .a4-document-page[data-page]');
            if (!sheets.length) {
                alert('Generate a training report before exporting it.');
                return;
            }

            const opening = button.dataset.hgr1Pdf === 'print';
            const viewer = opening ? window.open('', '_blank') : null;
            if (opening && !viewer) {
                alert('The PDF viewer could not open. Use Save A4 PDF to download the report.');
                return;
            }
            exporting = true;
            const label = button.innerHTML;
            const panels = [progressPanel];
            button.textContent = 'Preparing PDF...';
            for (const control of buttons) control.disabled = true;
            try {
                if (viewer) {
                    viewer.opener = null;
                    viewer.document.title = 'HGR1 - Preparing PDF';
                    viewer.document.body.style.cssText = 'font: 16px system-ui; max-width: 38rem; margin: 4rem auto; padding: 0 1rem;';
                    const popupProgress = viewer.document.importNode(progressPanel, true);
                    viewer.document.body.appendChild(popupProgress);
                    panels.push(popupProgress);
                }
                const url = URL.createObjectURL(await createPdf(sheets, panels));
                if (viewer && !viewer.closed) {
                    viewer.location.replace(url);
                } else {
                    const link = document.createElement('a');
                    link.href = url;
                    link.download = 'HGR1-Training-Report.pdf';
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                }
                setTimeout(() => URL.revokeObjectURL(url), 60000);
            } catch (error) {
                viewer?.close();
                console.error('HGR1 PDF export failed:', error);
                alert('The A4 report could not be exported. Generate the report again and retry.');
            } finally {
                progressPanel.hidden = true;
                button.innerHTML = label;
                for (const control of buttons) control.disabled = false;
                exporting = false;
            }
        });
    }
}());
