export function createIsoOfficeRenderer(canvas, options = {}) {
    const ctx = canvas.getContext('2d');
    const imageCache = new Map();

    const STAGE_W = 760;
    const STAGE_D = 380;
    const STAGE_WALL_H = 114;
    const STAGE_CAM_DIST = 920;

    const state = {
        buildings: options.buildings || [],
        live: options.live || { avatars: [], building_counts: {}, room_counts: {} },
        viewMode: 'campus', // 'campus' | 'building'
        selectedBuildingId: options.buildings?.[0]?.id || null,
        selectedFloor: 1,
        selectedRoomId: null,
        selectedAvatarId: null,
        hoveredTarget: null,
        showNpcs: options.showNpcs ?? true,
        zoom: 1,
        panX: 0,
        panY: 0,
        dragging: false,
        dragMoved: false,
        lastPointerX: 0,
        lastPointerY: 0,
        hitRegions: [],
        animFrameId: null,
        destroyed: false,
    };

    const onSelectBuilding = options.onSelectBuilding || (() => {});
    const onSelectRoom = options.onSelectRoom || (() => {});
    const onSelectAvatar = options.onSelectAvatar || (() => {});

    function shade(hex, delta) {
        if (!hex || !hex.startsWith('#')) return '#cbd5e1';
        const num = parseInt(hex.slice(1), 16);
        const r = Math.min(255, Math.max(0, (num >> 16) + delta));
        const g = Math.min(255, Math.max(0, ((num >> 8) & 0xff) + delta));
        const b = Math.min(255, Math.max(0, (num & 0xff) + delta));
        return `rgb(${r},${g},${b})`;
    }

    function getImage(url) {
        if (!url) return null;
        if (imageCache.has(url)) {
            return imageCache.get(url);
        }
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.src = url;
        imageCache.set(url, img);
        return img;
    }

    // Isometric projection (used for Campus Overview)
    function iso(x, y, z = 0) {
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 560;
        const baseScale = Math.min(w / 1080, h / 590) * 0.74 * state.zoom;
        const originX = w * 0.5 + state.panX;
        const originY = h * 0.12 + state.panY;
        return {
            x: originX + (x - y) * 0.9 * baseScale,
            y: originY + (x + y) * 0.45 * baseScale - z * baseScale * 1.15,
        };
    }

    // 1-Point Front Cutaway Perspective (used for Building Floor Diorama matching reference)
    function stageProj(x, y, z = 0) {
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 540;
        const baseScale = Math.min(w / 860, h / 465) * 0.96 * state.zoom;
        const clampedY = Math.max(-40, Math.min(STAGE_D + 40, y));
        const factor = STAGE_CAM_DIST / (STAGE_CAM_DIST + (STAGE_D - clampedY));
        const originX = w * 0.5 + state.panX;
        const originY = h * 0.36 + state.panY;
        return {
            x: originX + (x - STAGE_W * 0.5) * factor * baseScale,
            y: originY + (y * 0.55 - z * 0.94) * factor * baseScale,
        };
    }

    function activeProj(x, y, z = 0) {
        return state.viewMode === 'building' ? stageProj(x, y, z) : iso(x, y, z);
    }

    function polyPath(points) {
        ctx.beginPath();
        points.forEach((p, idx) => {
            if (idx === 0) ctx.moveTo(p.x, p.y);
            else ctx.lineTo(p.x, p.y);
        });
        ctx.closePath();
    }

    function drawQuadPoints(pts, fill, stroke = null, lineWidth = 1) {
        polyPath(pts);
        if (fill) {
            ctx.fillStyle = fill;
            ctx.fill();
        }
        if (stroke) {
            ctx.strokeStyle = stroke;
            ctx.lineWidth = lineWidth;
            ctx.stroke();
        }
        return pts;
    }

    function drawFlatQuad(x, y, z, w, h, fill, stroke = null, lineWidth = 1, proj = activeProj) {
        const pts = [proj(x, y, z), proj(x + w, y, z), proj(x + w, y + h, z), proj(x, y + h, z)];
        return drawQuadPoints(pts, fill, stroke, lineWidth);
    }

    // Isometric 3D Box
    function drawPrism(x, y, z, w, h, dz, topColor, leftColor, rightColor, strokeColor = 'rgba(71, 63, 52, 0.25)') {
        const top = [iso(x, y, z + dz), iso(x + w, y, z + dz), iso(x + w, y + h, z + dz), iso(x, y + h, z + dz)];
        const left = [iso(x, y + h, z), iso(x + w, y + h, z), iso(x + w, y + h, z + dz), iso(x, y + h, z + dz)];
        const right = [iso(x + w, y, z), iso(x + w, y + h, z), iso(x + w, y + h, z + dz), iso(x + w, y, z + dz)];

        drawQuadPoints(left, leftColor, strokeColor, 0.8);
        drawQuadPoints(right, rightColor, strokeColor, 0.8);
        drawQuadPoints(top, topColor, strokeColor, 0.8);

        return { top, left, right };
    }

    // Cutaway Perspective 3D Box (center-aware painter face culling)
    function drawStageBox(x, y, z, w, d, dz, topColor, frontColor, sideColor, strokeColor = 'rgba(56, 44, 30, 0.2)') {
        const centerRef = STAGE_W * 0.5;
        const showRightFace = x + w < centerRef - 2;
        const showLeftFace = x > centerRef + 2;

        if (showRightFace) {
            const rightPts = [
                stageProj(x + w, y, z),
                stageProj(x + w, y + d, z),
                stageProj(x + w, y + d, z + dz),
                stageProj(x + w, y, z + dz),
            ];
            drawQuadPoints(rightPts, sideColor, strokeColor, 0.65);
        } else if (showLeftFace) {
            const leftPts = [
                stageProj(x, y, z),
                stageProj(x, y + d, z),
                stageProj(x, y + d, z + dz),
                stageProj(x, y, z + dz),
            ];
            drawQuadPoints(leftPts, sideColor, strokeColor, 0.65);
        }

        const frontPts = [
            stageProj(x, y + d, z),
            stageProj(x + w, y + d, z),
            stageProj(x + w, y + d, z + dz),
            stageProj(x, y + d, z + dz),
        ];
        drawQuadPoints(frontPts, frontColor, strokeColor, 0.65);

        const topPts = [
            stageProj(x, y, z + dz),
            stageProj(x + w, y, z + dz),
            stageProj(x + w, y + d, z + dz),
            stageProj(x, y + d, z + dz),
        ];
        drawQuadPoints(topPts, topColor, strokeColor, 0.65);

        return { top: topPts, front: frontPts };
    }

    // Stylized Round Sculptural Tree in Tiered Planter (matching center & plant pots in reference image)
    function drawSculpturalTree(x, y, z, scaleFactor = 1, tiered = false, proj = activeProj) {
        const basePos = proj(x, y, z);
        const s = scaleFactor;

        // Soft ambient floor shadow
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(basePos.x + 2 * s, basePos.y + 1.5 * s, (tiered ? 24 : 11) * s, (tiered ? 9 : 4.5) * s, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(78, 57, 36, 0.16)';
        ctx.fill();
        ctx.restore();

        if (tiered) {
            // Tiered circular architectural planter bench + cream pot
            const drawCylinder = (rx, ry, heightPx, topFill, sideFill) => {
                const topY = basePos.y - heightPx;
                ctx.fillStyle = sideFill;
                ctx.beginPath();
                ctx.ellipse(basePos.x, basePos.y, rx, ry, 0, 0, Math.PI);
                ctx.lineTo(basePos.x - rx, topY);
                ctx.ellipse(basePos.x, topY, rx, ry, 0, Math.PI, Math.PI * 2);
                ctx.lineTo(basePos.x + rx, basePos.y);
                ctx.closePath();
                ctx.fill();

                ctx.beginPath();
                ctx.ellipse(basePos.x, topY, rx, ry, 0, 0, Math.PI * 2);
                ctx.fillStyle = topFill;
                ctx.fill();
                ctx.strokeStyle = 'rgba(115, 92, 68, 0.25)';
                ctx.lineWidth = 0.8;
                ctx.stroke();
            };

            // Outer walnut curb base + cream stone tier + inner soil pot
            drawCylinder(23 * s, 8.5 * s, 5 * s, '#b48b5e', '#86623b');
            drawCylinder(18.5 * s, 6.8 * s, 10.5 * s, '#f3efe8', '#dcd4c8');
            drawCylinder(13 * s, 4.8 * s, 18 * s, '#ede8df', '#d4cbc0');

            // Soil fill
            ctx.beginPath();
            ctx.ellipse(basePos.x, basePos.y - 18 * s, 10.5 * s, 3.6 * s, 0, 0, Math.PI * 2);
            ctx.fillStyle = '#5c4028';
            ctx.fill();

            // Trunk & branches
            const trunkBaseY = basePos.y - 18 * s;
            ctx.strokeStyle = '#6f4a27';
            ctx.lineCap = 'round';
            ctx.lineWidth = 4.6 * s;
            ctx.beginPath();
            ctx.moveTo(basePos.x, trunkBaseY);
            ctx.lineTo(basePos.x, trunkBaseY - 22 * s);
            ctx.stroke();

            ctx.lineWidth = 2.6 * s;
            ctx.beginPath();
            ctx.moveTo(basePos.x, trunkBaseY - 12 * s);
            ctx.lineTo(basePos.x - 10 * s, trunkBaseY - 22 * s);
            ctx.moveTo(basePos.x, trunkBaseY - 15 * s);
            ctx.lineTo(basePos.x + 11 * s, trunkBaseY - 24 * s);
            ctx.stroke();

            // Multi-sphere soft olive/sage architectural canopy
            const puffs = [
                { dx: -13 * s, dy: -41 * s, r: 11 * s, c1: '#8cad66', c2: '#5f7e3f' },
                { dx: 13 * s, dy: -42 * s, r: 10.5 * s, c1: '#86a760', c2: '#5a793b' },
                { dx: -6 * s, dy: -52 * s, r: 12.5 * s, c1: '#95b66e', c2: '#648543' },
                { dx: 7 * s, dy: -50 * s, r: 11.5 * s, c1: '#8eae67', c2: '#5f7f3f' },
                { dx: 0, dy: -44 * s, r: 13.5 * s, c1: '#9fc078', c2: '#6b8c48' },
            ];
            puffs.forEach((p) => {
                const g = ctx.createRadialGradient(
                    basePos.x + p.dx - p.r * 0.3,
                    basePos.y + p.dy - p.r * 0.35,
                    p.r * 0.12,
                    basePos.x + p.dx,
                    basePos.y + p.dy,
                    p.r
                );
                g.addColorStop(0, p.c1);
                g.addColorStop(1, p.c2);
                ctx.beginPath();
                ctx.arc(basePos.x + p.dx, basePos.y + p.dy, p.r, 0, Math.PI * 2);
                ctx.fillStyle = g;
                ctx.fill();
            });
            return;
        }

        // Medium/Small Architectural Potted Tree / Plant
        const potTopY = basePos.y - 10 * s;
        ctx.fillStyle = '#332d27';
        ctx.beginPath();
        ctx.moveTo(basePos.x - 5.2 * s, potTopY);
        ctx.lineTo(basePos.x + 5.2 * s, potTopY);
        ctx.lineTo(basePos.x + 3.8 * s, basePos.y);
        ctx.lineTo(basePos.x - 3.8 * s, basePos.y);
        ctx.closePath();
        ctx.fill();

        ctx.beginPath();
        ctx.ellipse(basePos.x, potTopY, 5.2 * s, 1.9 * s, 0, 0, Math.PI * 2);
        ctx.fillStyle = '#5c4028';
        ctx.fill();

        // Stem
        ctx.strokeStyle = '#6f4a27';
        ctx.lineWidth = 2.1 * s;
        ctx.beginPath();
        ctx.moveTo(basePos.x, potTopY);
        ctx.lineTo(basePos.x, potTopY - 12 * s);
        ctx.stroke();

        // Soft spherical foliage cluster
        [
            { dx: -4 * s, dy: -16 * s, r: 5.8 * s, hi: '#7fa858', lo: '#4b7330' },
            { dx: 4.5 * s, dy: -15 * s, r: 5.5 * s, hi: '#77a050', lo: '#476d2c' },
            { dx: 0, dy: -21 * s, r: 6.8 * s, hi: '#8bb464', lo: '#527a35' },
        ].forEach((p) => {
            const g = ctx.createRadialGradient(
                basePos.x + p.dx - p.r * 0.25,
                potTopY + p.dy - p.r * 0.3,
                1,
                basePos.x + p.dx,
                potTopY + p.dy,
                p.r
            );
            g.addColorStop(0, p.hi);
            g.addColorStop(1, p.lo);
            ctx.beginPath();
            ctx.arc(basePos.x + p.dx, potTopY + p.dy, p.r, 0, Math.PI * 2);
            ctx.fillStyle = g;
            ctx.fill();
        });
    }

    function drawBuildingWindows(x, y, w, h, floors, zPerFloor, isLeftFace = true) {
        const cols = Math.max(2, Math.floor((isLeftFace ? w : h) / 26));
        for (let fl = 0; fl < floors; fl++) {
            const zBase = fl * zPerFloor + 5;
            for (let c = 0; c < cols; c++) {
                const offset = 9 + c * 22;
                if (isLeftFace && offset + 13 < w) {
                    const p1 = iso(x + offset, y + h + 0.3, zBase);
                    const p2 = iso(x + offset + 13, y + h + 0.3, zBase);
                    const p3 = iso(x + offset + 13, y + h + 0.3, zBase + 7.5);
                    const p4 = iso(x + offset, y + h + 0.3, zBase + 7.5);
                    drawQuadPoints([p1, p2, p3, p4], '#a7cce2', '#334155', 0.7);
                } else if (!isLeftFace && offset + 13 < h) {
                    const p1 = iso(x + w + 0.3, y + offset, zBase);
                    const p2 = iso(x + w + 0.3, y + offset + 13, zBase);
                    const p3 = iso(x + w + 0.3, y + offset + 13, zBase + 7.5);
                    const p4 = iso(x + w + 0.3, y + offset, zBase + 7.5);
                    drawQuadPoints([p1, p2, p3, p4], '#8eb8d1', '#334155', 0.7);
                }
            }
        }
    }

    // Crisp White Rounded Speech/Status Bubble matching reference image!
    function measurePillLabel(line1, line2 = null) {
        ctx.save();
        ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
        const w1 = ctx.measureText(line1).width;
        ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
        const w2 = line2 ? ctx.measureText(line2).width : 0;
        ctx.restore();
        return {
            boxW: Math.max(w1, w2) + 26,
            boxH: line2 ? 32 : 22,
        };
    }

    function drawPillLabel(cx, cy, line1, line2 = null, accent = '#10b981', active = false, compactPointer = true) {
        ctx.save();
        const { boxW, boxH } = measurePillLabel(line1, line2);
        const rx = cx - boxW / 2;
        const ry = cy - boxH / 2;

        // Soft architectural drop shadow
        ctx.shadowColor = 'rgba(42, 32, 20, 0.16)';
        ctx.shadowBlur = 10;
        ctx.shadowOffsetY = 3;

        ctx.fillStyle = active ? '#ffffff' : 'rgba(255, 255, 255, 0.96)';
        ctx.strokeStyle = active ? accent : 'rgba(203, 194, 181, 0.9)';
        ctx.lineWidth = active ? 1.8 : 1;
        ctx.beginPath();
        ctx.roundRect(rx, ry, boxW, boxH, 9);
        ctx.fill();

        ctx.shadowColor = 'transparent';
        ctx.stroke();

        // Small speech bubble tail pointer
        if (compactPointer) {
            ctx.fillStyle = active ? '#ffffff' : 'rgba(255, 255, 255, 0.96)';
            ctx.beginPath();
            ctx.moveTo(cx - 4, ry + boxH - 0.5);
            ctx.lineTo(cx + 4, ry + boxH - 0.5);
            ctx.lineTo(cx, ry + boxH + 5);
            ctx.closePath();
            ctx.fill();
        }

        // Colored status dot/badge on left inside bubble
        ctx.fillStyle = accent;
        ctx.beginPath();
        ctx.arc(rx + 9, ry + (line2 ? 10 : boxH * 0.5), 3.2, 0, Math.PI * 2);
        ctx.fill();

        ctx.textAlign = 'left';
        ctx.fillStyle = '#1e293b';
        ctx.font = '700 10px "Plus Jakarta Sans", sans-serif';
        ctx.fillText(line1, rx + 16, ry + (line2 ? 13 : 14.5));

        if (line2) {
            ctx.fillStyle = '#64748b';
            ctx.font = '600 9px "Plus Jakarta Sans", sans-serif';
            ctx.fillText(line2, rx + 16, ry + 25.5);
        }
        ctx.restore();
    }

    function drawOverlayLabels(labels) {
        const placed = [];
        labels.forEach((lbl) => {
            const { boxW, boxH } = measurePillLabel(lbl.line1, lbl.line2);
            const anchorX = lbl.cx;
            const anchorY = lbl.cy;
            let cx = anchorX;
            let cy = anchorY;

            for (let attempt = 0; attempt < 12; attempt++) {
                const collides = placed.some(
                    (p) =>
                        Math.abs(cx - p.cx) < (boxW + p.boxW) * 0.5 + 5 &&
                        Math.abs(cy - p.cy) < (boxH + p.boxH) * 0.5 + 4
                );
                if (!collides) break;
                const step = Math.ceil((attempt + 1) / 2) * 24;
                cy = anchorY + (attempt % 2 === 0 ? -step : step);
            }

            if (Math.abs(cy - anchorY) > 6) {
                ctx.save();
                ctx.strokeStyle = 'rgba(120, 113, 108, 0.45)';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(anchorX, anchorY);
                ctx.lineTo(cx, cy);
                ctx.stroke();
                ctx.fillStyle = lbl.accent || '#64748b';
                ctx.beginPath();
                ctx.arc(anchorX, anchorY, 2.5, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            }

            placed.push({ cx, cy, boxW, boxH });
            drawPillLabel(cx, cy, lbl.line1, lbl.line2, lbl.accent, lbl.active, true);
        });
    }

    function gpsColor(status) {
        if (status === 'valid') return '#10b981';
        if (status === 'weak_signal') return '#f59e0b';
        if (status === 'out_of_range') return '#ef4444';
        return '#64748b';
    }

    function formatTimer(iso) {
        if (!iso) return '00:00';
        const diff = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 1000));
        const h = Math.floor(diff / 3600);
        const m = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
        const s = String(diff % 60).padStart(2, '0');
        return h > 0 ? `${h}:${m}:${s}` : `${m}:${s}`;
    }

    function truncate(text, max) {
        if (!text) return '';
        return text.length > max ? `${text.slice(0, max - 1)}…` : text;
    }

    // ==================== NPC SISWA (LINGKUNGAN SEKOLAH HIDUP) ====================
    const CAMPUS_NPCS = [
        { type: 'walk', x1: 235, y1: 55, x2: 235, y2: 210, speed: 0.22, phase: 0.2, hair: '#1e293b', bottom: '#475569', pack: '#2563eb', bubble: 'Menuju Kelas' },
        { type: 'walk', x1: 295, y1: 210, x2: 295, y2: 65, speed: 0.19, phase: 1.5, hair: '#451a03', bottom: '#1e3a8a', pack: '#dc2626' },
        { type: 'walk', x1: 255, y1: 225, x2: 255, y2: 395, speed: 0.24, phase: 2.3, hair: '#0f172a', bottom: '#475569', pack: '#059669', bubble: 'Istirahat' },
        { type: 'walk', x1: 285, y1: 410, x2: 285, y2: 560, speed: 0.2, phase: 0.9, hair: '#78350f', bottom: '#1e3a8a', pack: '#f59e0b' },
        { type: 'walk', x1: 55, y1: 208, x2: 230, y2: 208, speed: 0.21, phase: 1.1, hair: '#1e293b', bottom: '#475569', pack: '#3b82f6' },
        { type: 'walk', x1: 240, y1: 212, x2: 430, y2: 212, speed: 0.18, phase: 2.8, hair: '#0f172a', bottom: '#1e3a8a', pack: '#8b5cf6', bubble: 'Menuju Lab' },
        { type: 'walk', x1: 430, y1: 206, x2: 590, y2: 206, speed: 0.23, phase: 0.5, hair: '#451a03', bottom: '#475569', pack: '#10b981' },
        { type: 'walk', x1: 60, y1: 406, x2: 290, y2: 406, speed: 0.2, phase: 3.1, hair: '#1e293b', bottom: '#1e3a8a', pack: '#ec4899' },
        { type: 'walk', x1: 310, y1: 408, x2: 530, y2: 408, speed: 0.17, phase: 1.8, hair: '#78350f', bottom: '#475569', pack: '#0ea5e9' },
        { type: 'walk', x1: 440, y1: 260, x2: 440, y2: 405, speed: 0.21, phase: 2.2, hair: '#0f172a', bottom: '#1e3a8a', pack: '#eab308' },
        { type: 'walk', x1: 140, y1: 142, x2: 192, y2: 168, speed: 0.55, phase: 0.4, hair: '#1e293b', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 190, y1: 140, x2: 145, y2: 168, speed: 0.52, phase: 1.9, hair: '#451a03', bottom: '#475569', sport: true },
        { type: 'walk', x1: 155, y1: 136, x2: 185, y2: 155, speed: 0.48, phase: 3.0, hair: '#0f172a', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 165, y1: 170, x2: 165, y2: 142, speed: 0.5, phase: 2.5, hair: '#78350f', bottom: '#475569', sport: true },
        { type: 'walk', x1: 248, y1: 138, x2: 268, y2: 162, speed: 0.42, phase: 0.8, hair: '#1e293b', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 294, y1: 160, x2: 274, y2: 138, speed: 0.45, phase: 2.1, hair: '#451a03', bottom: '#475569', sport: true },
        { type: 'walk', x1: 118, y1: 332, x2: 178, y2: 378, speed: 0.58, phase: 0.3, hair: '#0f172a', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 175, y1: 376, x2: 122, y2: 335, speed: 0.54, phase: 1.7, hair: '#1e293b', bottom: '#475569', sport: true },
        { type: 'walk', x1: 195, y1: 330, x2: 258, y2: 378, speed: 0.6, phase: 2.9, hair: '#451a03', bottom: '#1e3a8a', sport: true },
        { type: 'walk', x1: 256, y1: 372, x2: 202, y2: 334, speed: 0.5, phase: 0.9, hair: '#78350f', bottom: '#475569', sport: true },
        { type: 'walk', x1: 112, y1: 355, x2: 126, y2: 355, speed: 0.35, phase: 1.2, hair: '#0f172a', bottom: '#0f172a', sport: true },
        { type: 'walk', x1: 266, y1: 355, x2: 276, y2: 355, speed: 0.35, phase: 2.4, hair: '#1e293b', bottom: '#0f172a', sport: true },
        { type: 'idle', x: 56, y: 262, phase: 0.4, hair: '#1e293b', bottom: '#475569', pack: '#f97316' },
        { type: 'idle', x: 72, y: 264, phase: 1.3, hair: '#451a03', bottom: '#1e3a8a', pack: '#2563eb' },
        { type: 'idle', x: 112, y: 318, phase: 2.0, hair: '#0f172a', bottom: '#475569', pack: '#10b981' },
        { type: 'idle', x: 472, y: 236, phase: 0.7, hair: '#78350f', bottom: '#1e3a8a', pack: '#ec4899' },
        { type: 'idle', x: 492, y: 238, phase: 2.6, hair: '#1e293b', bottom: '#475569', pack: '#6366f1' },
        { type: 'idle', x: 438, y: 392, phase: 1.4, hair: '#0f172a', bottom: '#1e3a8a', pack: '#eab308' },
    ];

    function drawStudentNpc(worldX, worldY, worldZ, npc, timeSec, walking = true, scale = 0.72, proj = activeProj, bubbleQueue = null) {
        const phase = npc.phase || 0;
        const activity = npc.activity || (walking ? 'walk' : 'idle');
        const stride = walking ? Math.sin(timeSec * 6.5 + phase) : 0;
        const bob = walking
            ? Math.abs(Math.cos(timeSec * 6.5 + phase)) * 1.8
            : activity === 'exercise'
                ? Math.abs(Math.sin(timeSec * 5.2 + phase)) * 2.8
                : activity === 'pray'
                    ? Math.sin(timeSec * 1.8 + phase) * 2.2
                    : Math.sin(timeSec * 2.8 + phase) * 1.1;
        const pos = proj(worldX, worldY, worldZ);

        // Soft floor shadow
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 1, 6 * scale, 2.8 * scale, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(58, 44, 28, 0.22)';
        ctx.fill();
        ctx.restore();

        // Legs
        ctx.fillStyle = npc.bottom || '#334155';
        ctx.fillRect(pos.x - 3.2 * scale, pos.y - 7 * scale + stride * 1.5, 2.7 * scale, 7 * scale);
        ctx.fillRect(pos.x + 0.5 * scale, pos.y - 7 * scale - stride * 1.5, 2.7 * scale, 7 * scale);

        // Backpack
        if (npc.pack) {
            ctx.fillStyle = npc.pack;
            ctx.beginPath();
            ctx.roundRect(pos.x - 6.4 * scale, pos.y - 15 * scale + bob, 2.6 * scale, 7.5 * scale, 1.2 * scale);
            ctx.fill();
        }

        // Torso
        ctx.beginPath();
        ctx.roundRect(pos.x - 5.2 * scale, pos.y - 17 * scale + bob, 10.4 * scale, 10.5 * scale, 3 * scale);
        ctx.fillStyle = npc.shirt || (npc.sport ? '#0284c7' : '#ffffff');
        ctx.fill();
        ctx.strokeStyle = npc.sport ? '#0369a1' : '#cbd5e1';
        ctx.lineWidth = 0.9;
        ctx.stroke();

        // Animated Arms
        const armColor = npc.shirt || (npc.sport ? '#0284c7' : '#e2e8f0');
        ctx.fillStyle = armColor;
        if (activity === 'type') {
            const lArm = Math.sin(timeSec * 16 + phase) * 2.2 * scale;
            const rArm = Math.cos(timeSec * 16 + phase) * 2.2 * scale;
            ctx.fillRect(pos.x - 7.2 * scale, pos.y - 14.5 * scale + bob + lArm, 2.3 * scale, 5.5 * scale);
            ctx.fillRect(pos.x + 4.9 * scale, pos.y - 14.5 * scale + bob + rArm, 2.3 * scale, 5.5 * scale);
        } else if (activity === 'write') {
            const rWave = Math.sin(timeSec * 9 + phase) * 2 * scale;
            const raiseHand = Math.sin(timeSec * 1.1 + phase) > 0.82;
            ctx.fillRect(pos.x - 7.2 * scale, pos.y - 14.5 * scale + bob, 2.3 * scale, 5.5 * scale);
            if (raiseHand) {
                ctx.fillRect(pos.x + 4.9 * scale, pos.y - 21.5 * scale + bob, 2.3 * scale, 7.5 * scale);
            } else {
                ctx.fillRect(pos.x + 4.9 * scale, pos.y - 14.5 * scale + bob + rWave, 2.3 * scale, 5.5 * scale);
            }
        } else if (activity === 'speak' || activity === 'exercise') {
            const wave = Math.sin(timeSec * 6 + phase) * 3.5 * scale;
            ctx.fillRect(pos.x - 7.2 * scale, pos.y - 16.5 * scale + bob - Math.abs(wave), 2.3 * scale, 6 * scale);
            ctx.fillRect(pos.x + 4.9 * scale, pos.y - 16.5 * scale + bob - Math.abs(wave * 0.8), 2.3 * scale, 6 * scale);
        } else if (activity === 'read') {
            ctx.fillRect(pos.x - 6.8 * scale, pos.y - 13.5 * scale + bob, 2.2 * scale, 5 * scale);
            ctx.fillRect(pos.x + 4.6 * scale, pos.y - 13.5 * scale + bob, 2.2 * scale, 5 * scale);
            ctx.fillStyle = '#fef3c7';
            ctx.fillRect(pos.x - 4 * scale, pos.y - 12.5 * scale + bob, 8 * scale, 3.5 * scale);
        } else {
            ctx.fillRect(pos.x - 7 * scale, pos.y - 15 * scale + bob + stride * 1.2, 2.2 * scale, 5.5 * scale);
            ctx.fillRect(pos.x + 4.8 * scale, pos.y - 15 * scale + bob - stride * 1.2, 2.2 * scale, 5.5 * scale);
        }

        // Head
        const headY = pos.y - 22.5 * scale + bob;
        const headR = 5.4 * scale;
        ctx.beginPath();
        ctx.arc(pos.x, headY, headR, 0, Math.PI * 2);
        ctx.fillStyle = '#fed7aa';
        ctx.fill();

        // Hair cap
        ctx.beginPath();
        ctx.arc(pos.x, headY - 1 * scale, headR + 0.3, Math.PI, Math.PI * 2);
        ctx.fillStyle = npc.hair || '#1e293b';
        ctx.fill();

        if (npc.bubble && bubbleQueue) {
            bubbleQueue.push({
                cx: pos.x,
                cy: headY - 18,
                line1: npc.bubble,
                line2: npc.subBubble || null,
                accent: npc.bubbleAccent || '#3b82f6',
                active: false,
            });
        }
    }

    function drawCampusNpcsAndBalls(timeSec, labelQueue) {
        if (!state.showNpcs) return;

        CAMPUS_NPCS.forEach((npc) => {
            if (npc.type === 'walk') {
                const t = (Math.sin(timeSec * npc.speed + npc.phase) + 1) * 0.5;
                const wx = npc.x1 + (npc.x2 - npc.x1) * t;
                const wy = npc.y1 + (npc.y2 - npc.y1) * t;
                drawStudentNpc(wx, wy, 0.8, npc, timeSec, true, 0.65, iso, labelQueue);
            } else {
                drawStudentNpc(npc.x, npc.y, 0.8, npc, timeSec, false, 0.65, iso);
            }
        });

        // Bola Basket
        const bx = 167 + Math.sin(timeSec * 1.8) * 18;
        const by = 156 + Math.cos(timeSec * 1.4) * 10;
        const bz = Math.abs(Math.sin(timeSec * 4.2)) * 8 + 1;
        const bPos = iso(bx, by, bz);
        ctx.beginPath();
        ctx.arc(bPos.x, bPos.y, 2.7, 0, Math.PI * 2);
        ctx.fillStyle = '#ea580c';
        ctx.fill();

        // Bola Sepak
        const sx = 190 + Math.sin(timeSec * 1.5) * 48;
        const sy = 355 + Math.cos(timeSec * 2.1) * 18;
        const sPos = iso(sx, sy, 1);
        ctx.beginPath();
        ctx.arc(sPos.x, sPos.y, 2.8, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = '#334155';
        ctx.lineWidth = 0.8;
        ctx.stroke();
    }

    function drawCharacter(worldX, worldY, worldZ, avatar, idx, timeSec, compact = false, bubbleQueue = null, proj = activeProj) {
        const bob = Math.sin(timeSec * 3.4 + idx * 1.4) * (compact ? 1.5 : 2.5);
        const pos = proj(worldX, worldY, worldZ);
        const color = gpsColor(avatar.gps_status);
        const pulse = (Math.sin(timeSec * 4 + idx) + 1) * 0.5;

        // GPS floor pulse ring
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 2, (compact ? 9 : 14) + pulse * 5, (compact ? 5 : 6.5) + pulse * 2.2, 0, 0, Math.PI * 2);
        ctx.strokeStyle = color;
        ctx.globalAlpha = 0.65 - pulse * 0.4;
        ctx.lineWidth = 1.8;
        ctx.stroke();
        ctx.restore();

        // Soft floor shadow
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(pos.x, pos.y + 1, compact ? 6 : 9, compact ? 3 : 4, 0, 0, Math.PI * 2);
        ctx.fillStyle = 'rgba(62, 46, 28, 0.25)';
        ctx.fill();
        ctx.restore();

        const scale = compact ? 0.72 : 1.02;
        const bodyColor = avatar.role === 'staff' ? '#4f46e5' : (avatar.role === 'admin' ? '#d97706' : '#0284c7');
        const darkBody = avatar.role === 'staff' ? '#3730a3' : (avatar.role === 'admin' ? '#b45309' : '#0369a1');

        // Legs
        ctx.fillStyle = '#1e293b';
        ctx.fillRect(pos.x - 4 * scale, pos.y - 7 * scale + bob * 0.3, 3 * scale, 7 * scale);
        ctx.fillRect(pos.x + 1 * scale, pos.y - 7 * scale - bob * 0.3, 3 * scale, 7 * scale);

        // Torso
        ctx.beginPath();
        ctx.roundRect(pos.x - 7 * scale, pos.y - 21 * scale + bob, 14 * scale, 14.5 * scale, 4.5 * scale);
        ctx.fillStyle = bodyColor;
        ctx.fill();
        ctx.strokeStyle = darkBody;
        ctx.lineWidth = 1.1;
        ctx.stroke();

        // Head / Avatar photo
        const headR = 9.5 * scale;
        const headY = pos.y - 30 * scale + bob;
        ctx.save();
        ctx.beginPath();
        ctx.arc(pos.x, headY, headR + 1.8, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();

        ctx.beginPath();
        ctx.arc(pos.x, headY, headR + 0.6, 0, Math.PI * 2);
        ctx.strokeStyle = color;
        ctx.lineWidth = 2.2;
        ctx.stroke();

        ctx.beginPath();
        ctx.arc(pos.x, headY, headR, 0, Math.PI * 2);
        ctx.clip();

        const img = getImage(avatar.avatar_url);
        if (img && img.complete && img.naturalWidth > 0) {
            ctx.drawImage(img, pos.x - headR, headY - headR, headR * 2, headR * 2);
        } else {
            ctx.fillStyle = '#334155';
            ctx.fillRect(pos.x - headR, headY - headR, headR * 2, headR * 2);
        }
        ctx.restore();

        if (!compact) {
            const label = `${truncate(avatar.name, 13)} • ${formatTimer(avatar.entered_at_iso)}`;
            if (bubbleQueue) {
                bubbleQueue.push({
                    cx: pos.x,
                    cy: headY - 27,
                    line1: label,
                    line2: truncate(avatar.activity_note, 22),
                    accent: color,
                    active: state.selectedAvatarId === avatar.activity_id,
                });
            } else {
                drawPillLabel(pos.x, headY - 27, label, truncate(avatar.activity_note, 22), color, state.selectedAvatarId === avatar.activity_id);
            }
        }

        return { cx: pos.x, cy: headY, r: compact ? 14 : 23 };
    }

    // ==================== RENDER OVERVIEW SEKOLAH (ARCHITECTURAL DIORAMA CAMPUS) ====================
    function renderSchoolOverview(timeSec) {
        const labelQueue = [];

        // Soft studio shadow under campus slab
        drawFlatQuad(10, 14, -12, 686, 666, 'rgba(72, 54, 34, 0.12)');

        // Architectural Diorama Base Slab (Light Travertine + Warm Oak Base Trim)
        drawPrism(0, 0, -10, 680, 660, 10, '#ebe5db', '#b58d60', '#967047', 'rgba(92, 69, 43, 0.3)');
        drawFlatQuad(12, 12, 0.2, 656, 636, '#e5ded2', '#cbbba6', 1.2);

        // Warm Cream-Stone Campus Walkways
        drawFlatQuad(218, 25, 0.4, 102, 575, '#f4efe6', '#d6cdc0', 0.8);
        drawFlatQuad(35, 198, 0.4, 595, 24, '#f4efe6', '#d6cdc0', 0.8);
        drawFlatQuad(35, 398, 0.4, 540, 20, '#f4efe6', '#d6cdc0', 0.8);

        // Landmark: GEDUNG G UNIV DJUANDA (Warm Architectural Block)
        drawPrism(442, 42, 0, 145, 148, 26, '#f6f2ea', '#dfd7ca', '#ccc2b2', '#94a3b8');
        drawBuildingWindows(442, 42, 145, 148, 2, 12, true);
        const ggCenter = iso(514, 116, 26);
        labelQueue.push({ cx: ggCenter.x, cy: ggCenter.y, line1: 'GEDUNG G', line2: 'UNIV DJUANDA', accent: '#64748b', active: false });

        // Landmark: Lapangan Basket (Sage turf + Terracotta court)
        drawFlatQuad(118, 122, 0.5, 98, 68, '#97be79', '#6e9453', 1.2);
        drawFlatQuad(128, 130, 0.7, 78, 52, '#c87346', '#f5e1cf', 1);
        const bskCenter = iso(167, 156, 0.8);
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(bskCenter.x, bskCenter.y, 11, 5.5, 0, 0, Math.PI * 2);
        ctx.strokeStyle = '#f5e1cf';
        ctx.lineWidth = 1;
        ctx.stroke();
        ctx.restore();
        drawPrism(126, 154, 0.8, 3, 4, 12, '#f8fafc', '#cbd5e1', '#94a3b8');
        drawPrism(205, 154, 0.8, 3, 4, 12, '#f8fafc', '#cbd5e1', '#94a3b8');

        // Landmark: Lapangan Tengah / Voli
        drawFlatQuad(236, 108, 0.5, 72, 82, '#99c07b', '#6e9453', 1);
        drawFlatQuad(242, 128, 0.7, 60, 42, '#cfa06b', '#f8edd8', 1);

        // Landmark: Lapangan Sepak Bola Hijau
        drawFlatQuad(102, 316, 0.5, 182, 78, '#81ab64', '#dcebd1', 1.5);
        for (let s = 0; s < 6; s++) {
            if (s % 2 === 0) {
                drawFlatQuad(104 + s * 30, 318, 0.6, 28, 74, 'rgba(155, 198, 120, 0.35)');
            }
        }
        const fldCenter = iso(193, 355, 0.8);
        ctx.save();
        ctx.beginPath();
        ctx.ellipse(fldCenter.x, fldCenter.y, 16, 8, 0, 0, Math.PI * 2);
        ctx.strokeStyle = '#f1f8ec';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        ctx.restore();

        // Landmark: Kantin 1, 2, 3, 4 (Warm Wood & Cream Pavilions) + FILKOM
        drawPrism(42, 224, 0, 38, 32, 14, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(96, 294, 0, 36, 22, 12, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(446, 200, 0, 82, 32, 14, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(426, 260, 0, 22, 120, 14, '#f4ede2', '#d7ae80', '#b88c5d');
        drawPrism(318, 412, 0, 100, 44, 14, '#dde7d8', '#b8c9b0', '#9ab090');
        drawPrism(532, 245, 0, 56, 165, 24, '#f6f2ea', '#dfd7ca', '#ccc2b2', '#94a3b8');
        const filCenter = iso(560, 328, 24);
        labelQueue.push({ cx: filCenter.x, cy: filCenter.y, line1: 'FILKOM', line2: null, accent: '#64748b', active: false });

        // Sculptural Architectural Trees around campus
        [[25, 25], [25, 175], [25, 360], [25, 510], [235, 35], [420, 25], [640, 200], [640, 510], [325, 565]].forEach(([tx, ty], i) => {
            drawSculpturalTree(tx, ty, 0.3, 1.0, i % 3 === 0, iso);
        });

        // NPC Siswa di area sekolah
        drawCampusNpcsAndBalls(timeSec, labelQueue);

        // Render Semua Gedung dalam gaya arsitektural cream-glass-wood
        const sorted = [...state.buildings].sort((a, b) => (a.iso_x + a.iso_y) - (b.iso_x + b.iso_y));
        const zPerFloor = 16;

        sorted.forEach((b) => {
            const count = state.live.building_counts?.[b.id] || 0;
            const totalH = Math.max(22, b.floors * zPerFloor + 6);
            const isSelected = state.hoveredTarget?.type === 'building' && state.hoveredTarget.id === b.id;
            const roofColor = isSelected ? '#ffffff' : '#faf6ef';
            const sideLeft = isSelected ? '#e7dfd2' : '#ded5c7';
            const sideRight = isSelected ? '#dad0c0' : '#cfc5b4';
            const rimColor = isSelected ? '#2563eb' : (count > 0 ? '#10b981' : '#8c7a64');

            if (b.code === 'GD-2') {
                drawFlatQuad(b.iso_x + 7, b.iso_y + 7, 0.3, 62, b.iso_h, 'rgba(65, 48, 30, 0.16)');
                const leftRes = drawPrism(b.iso_x, b.iso_y, 0, 62, b.iso_h, totalH, roofColor, sideLeft, sideRight, rimColor);
                drawBuildingWindows(b.iso_x, b.iso_y, 62, b.iso_h, b.floors, zPerFloor, true);

                drawFlatQuad(b.iso_x + 7, b.iso_y + 7, 0.3, b.iso_w, 60, 'rgba(65, 48, 30, 0.16)');
                const topRes = drawPrism(b.iso_x, b.iso_y, 0, b.iso_w, 60, totalH, roofColor, sideLeft, sideRight, rimColor);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, 60, b.floors, zPerFloor, true);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, 60, b.floors, zPerFloor, false);

                // Wood accent skylight on roof
                drawPrism(b.iso_x + 18, b.iso_y + 15, totalH, 24, 16, 4, '#a6cde2', '#8e6b46', '#725332');

                state.hitRegions.push({ type: 'building', id: b.id, poly: leftRes.top });
                state.hitRegions.push({ type: 'building', id: b.id, poly: topRes.top });
            } else {
                drawFlatQuad(b.iso_x + 7, b.iso_y + 7, 0.3, b.iso_w, b.iso_h, 'rgba(65, 48, 30, 0.16)');
                const res = drawPrism(b.iso_x, b.iso_y, 0, b.iso_w, b.iso_h, totalH, roofColor, sideLeft, sideRight, rimColor);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, b.iso_h, b.floors, zPerFloor, true);
                drawBuildingWindows(b.iso_x, b.iso_y, b.iso_w, b.iso_h, b.floors, zPerFloor, false);

                drawPrism(b.iso_x + b.iso_w * 0.25, b.iso_y + b.iso_h * 0.25, totalH, 16, 12, 4, '#a6cde2', '#8e6b46', '#725332');

                state.hitRegions.push({ type: 'building', id: b.id, poly: res.top });
            }

            const buildingAvatars = state.live.avatars.filter((a) => Number(a.building_id) === Number(b.id));
            buildingAvatars.slice(0, 3).forEach((av, idx) => {
                drawCharacter(
                    b.iso_x + 22 + idx * 24,
                    b.iso_y + (b.code === 'GD-2' ? 28 : b.iso_h * 0.5),
                    totalH,
                    av,
                    idx,
                    timeSec,
                    true,
                    null,
                    iso
                );
            });

            const center = iso(
                b.iso_x + (b.code === 'GD-2' ? 88 : b.iso_w * 0.5),
                b.iso_y + (b.code === 'GD-2' ? 34 : b.iso_h * 0.5),
                totalH + (buildingAvatars.length > 0 ? 24 : 10)
            );
            labelQueue.push({
                cx: center.x,
                cy: center.y,
                line1: b.code.replace('GD-', 'GEDUNG '),
                line2: `${count} aktif • ${b.floors} Lt`,
                accent: count > 0 ? '#10b981' : '#3b82f6',
                active: isSelected || count > 0,
            });
        });

        drawOverlayLabels(labelQueue);
    }

    // ==================== HERINGBONE FLOOR & ARCHITECTURAL SHELL (CUTAWAY VIEW) ====================
    function drawHerringboneOakFloor() {
        // Ambient shadow under floor slab
        drawFlatQuad(-10, 12, -16, STAGE_W + 20, STAGE_D + 16, 'rgba(65, 48, 28, 0.14)', null, 0, stageProj);

        // Oak Front Slab Fascia & Bevel
        const frontFace = [
            stageProj(0, STAGE_D, -13),
            stageProj(STAGE_W, STAGE_D, -13),
            stageProj(STAGE_W, STAGE_D, 0),
            stageProj(0, STAGE_D, 0),
        ];
        drawQuadPoints(frontFace, '#a27a50', '#7e5a36', 1);

        // Subtle left & right slab thickness edges
        drawQuadPoints([
            stageProj(0, 0, -13),
            stageProj(0, STAGE_D, -13),
            stageProj(0, STAGE_D, 0),
            stageProj(0, 0, 0),
        ], '#8c6640', '#72502f', 0.8);
        drawQuadPoints([
            stageProj(STAGE_W, 0, -13),
            stageProj(STAGE_W, STAGE_D, -13),
            stageProj(STAGE_W, STAGE_D, 0),
            stageProj(STAGE_W, 0, 0),
        ], '#8c6640', '#72502f', 0.8);

        // Main Warm Light Oak Parquet Floor Quad
        const floorPoly = drawFlatQuad(0, 0, 0, STAGE_W, STAGE_D, '#dfbd90', '#9f794d', 1.2, stageProj);

        // Clipped Herringbone Plank Pattern
        ctx.save();
        polyPath(floorPoly);
        ctx.clip();

        ctx.strokeStyle = 'rgba(154, 108, 60, 0.24)';
        ctx.lineWidth = 0.85;
        const stepX = 34;
        const stepY = 26;
        for (let row = 0; row * stepY < STAGE_D; row++) {
            const y0 = row * stepY;
            const y1 = y0 + stepY;
            for (let col = -1; col * stepX < STAGE_W + stepX; col++) {
                const x0 = col * stepX;
                const pA = stageProj(x0, y0, 0);
                const pB = stageProj(x0 + stepX * 0.5, y1, 0);
                const pC = stageProj(x0 + stepX, y0, 0);
                ctx.beginPath();
                ctx.moveTo(pA.x, pA.y);
                ctx.lineTo(pB.x, pB.y);
                ctx.lineTo(pC.x, pC.y);
                ctx.stroke();
            }
        }
        ctx.restore();
    }

    function drawArchitecturalShellWalls(timeSec) {
        // 1. Back Wall
        const backPts = [
            stageProj(0, 0, 0),
            stageProj(STAGE_W, 0, 0),
            stageProj(STAGE_W, 0, STAGE_WALL_H),
            stageProj(0, 0, STAGE_WALL_H),
        ];
        drawQuadPoints(backPts, '#e3ddd3', '#c8c0b4', 1);
        // Back wall baseboard
        drawQuadPoints([
            stageProj(0, 0, 0),
            stageProj(STAGE_W, 0, 0),
            stageProj(STAGE_W, 0, 5),
            stageProj(0, 0, 5),
        ], '#cbc3b7', null, 0);

        // Panoramic Cityscape Window on Back Wall (x=205..555, z=24..102)
        const winPts = [
            stageProj(205, 0.4, 24),
            stageProj(555, 0.4, 24),
            stageProj(555, 0.4, 102),
            stageProj(205, 0.4, 102),
        ];
        ctx.save();
        polyPath(winPts);
        const skyGrad = ctx.createLinearGradient(0, winPts[2].y, 0, winPts[0].y);
        skyGrad.addColorStop(0, '#c6e2f7');
        skyGrad.addColorStop(0.55, '#ebf4fb');
        skyGrad.addColorStop(1, '#f8f5ee');
        ctx.fillStyle = skyGrad;
        ctx.fill();
        ctx.clip();

        // City Skyline Silhouette inside Panoramic Window
        const towers = [
            [212, 18, 42], [234, 22, 58], [260, 16, 48], [282, 26, 66], [312, 20, 54],
            [338, 28, 72], [372, 22, 56], [400, 30, 68], [435, 24, 52], [464, 28, 64],
            [496, 22, 49], [522, 26, 57],
        ];
        towers.forEach(([bx, bw, bh], i) => {
            drawQuadPoints([
                stageProj(bx, 0.5, 24),
                stageProj(bx + bw, 0.5, 24),
                stageProj(bx + bw, 0.5, 24 + bh * 0.58),
                stageProj(bx, 0.5, 24 + bh * 0.58),
            ], i % 2 === 0 ? '#9ab3ca' : '#b1c6da', null, 0);
        });
        ctx.restore();

        // Black Steel Window Mullions
        drawQuadPoints(winPts, null, '#22272f', 2.2);
        [263, 321, 380, 439, 497].forEach((mx) => {
            const bPt = stageProj(mx, 0.5, 24);
            const tPt = stageProj(mx, 0.5, 102);
            ctx.strokeStyle = '#22272f';
            ctx.lineWidth = 1.6;
            ctx.beginPath();
            ctx.moveTo(bPt.x, bPt.y);
            ctx.lineTo(tPt.x, tPt.y);
            ctx.stroke();
        });
        const h1 = stageProj(205, 0.5, 62);
        const h2 = stageProj(555, 0.5, 62);
        ctx.strokeStyle = '#22272f';
        ctx.lineWidth = 1.4;
        ctx.beginPath();
        ctx.moveTo(h1.x, h1.y);
        ctx.lineTo(h2.x, h2.y);
        ctx.stroke();

        // Kanban / Jadwal Board on Back-Left Wall (x=54..188, z=32..96)
        const boardPts = [
            stageProj(54, 0.6, 34),
            stageProj(184, 0.6, 34),
            stageProj(184, 0.6, 94),
            stageProj(54, 0.6, 94),
        ];
        drawQuadPoints(boardPts, '#f8fafc', '#94a3b8', 1.2);
        const cardColors = ['#fb923c', '#38bdf8', '#4ade80', '#facc15', '#818cf8', '#f472b6'];
        for (let col = 0; col < 3; col++) {
            for (let row = 0; row < 2; row++) {
                drawQuadPoints([
                    stageProj(66 + col * 38, 0.7, 46 + row * 22),
                    stageProj(94 + col * 38, 0.7, 46 + row * 22),
                    stageProj(94 + col * 38, 0.7, 62 + row * 22),
                    stageProj(66 + col * 38, 0.7, 62 + row * 22),
                ], cardColors[(col + row * 3) % cardColors.length], null, 0);
            }
        }

        // Wall Clock & Shelves + Warm Pendant Bulbs on Back-Right Wall (x=572..730)
        const clkPos = stageProj(574, 0.8, 92);
        ctx.save();
        ctx.beginPath();
        ctx.arc(clkPos.x, clkPos.y, 10, 0, Math.PI * 2);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        ctx.strokeStyle = '#262b33';
        ctx.lineWidth = 1.6;
        ctx.stroke();
        const secAngle = (timeSec * 0.8) % (Math.PI * 2);
        ctx.beginPath();
        ctx.moveTo(clkPos.x, clkPos.y);
        ctx.lineTo(clkPos.x + Math.cos(secAngle - Math.PI * 0.5) * 6.5, clkPos.y + Math.sin(secAngle - Math.PI * 0.5) * 6.5);
        ctx.moveTo(clkPos.x, clkPos.y);
        ctx.lineTo(clkPos.x + 4, clkPos.y - 2);
        ctx.stroke();
        ctx.restore();

        // Shelves
        drawStageBox(605, 0.5, 68, 92, 9, 3, '#b88d5d', '#8c643b', '#6d4b29', null);
        drawStageBox(605, 0.5, 50, 92, 9, 3, '#b88d5d', '#8c643b', '#6d4b29', null);
        // Pendant Lamps
        [618, 646, 674].forEach((lx) => {
            const pTop = stageProj(lx, 18, 114);
            const pBulb = stageProj(lx, 18, 76);
            ctx.strokeStyle = '#334155';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(pTop.x, pTop.y);
            ctx.lineTo(pBulb.x, pBulb.y);
            ctx.stroke();
            ctx.fillStyle = '#f59e0b';
            ctx.beginPath();
            ctx.arc(pBulb.x, pBulb.y, 3.2, 0, Math.PI * 2);
            ctx.fill();
        });

        // 2. Left Cutaway Wall (x=0)
        drawQuadPoints([
            stageProj(0, 0, 0),
            stageProj(0, STAGE_D, 0),
            stageProj(0, STAGE_D, STAGE_WALL_H),
            stageProj(0, 0, STAGE_WALL_H),
        ], '#dad2c6', '#bdb3a5', 1);
        // Warm Walnut Accent Panel + Framed Painting on Left Wall
        drawQuadPoints([
            stageProj(0.8, 255, 0),
            stageProj(0.8, 345, 0),
            stageProj(0.8, 345, 92),
            stageProj(0.8, 255, 92),
        ], '#845934', '#5c3c20', 0.8);
        drawQuadPoints([
            stageProj(1.2, 272, 44),
            stageProj(1.2, 326, 44),
            stageProj(1.2, 326, 82),
            stageProj(1.2, 272, 82),
        ], '#f7efe6', '#4a321d', 1.6);
        drawQuadPoints([
            stageProj(1.4, 278, 50),
            stageProj(1.4, 320, 50),
            stageProj(1.4, 320, 76),
            stageProj(1.4, 278, 76),
        ], '#d97757', null, 0);

        // 3. Right Cutaway Wall (x=STAGE_W)
        drawQuadPoints([
            stageProj(STAGE_W, 0, 0),
            stageProj(STAGE_W, STAGE_D, 0),
            stageProj(STAGE_W, STAGE_D, STAGE_WALL_H),
            stageProj(STAGE_W, 0, STAGE_WALL_H),
        ], '#d4ccc0', '#b7ada0', 1);
        // Framed Abstract Artwork on Right Wall
        drawQuadPoints([
            stageProj(STAGE_W - 1, 215, 42),
            stageProj(STAGE_W - 1, 285, 42),
            stageProj(STAGE_W - 1, 285, 86),
            stageProj(STAGE_W - 1, 215, 86),
        ], '#f7f3ed', '#573b22', 1.6);
        drawQuadPoints([
            stageProj(STAGE_W - 1.3, 222, 48),
            stageProj(STAGE_W - 1.3, 278, 48),
            stageProj(STAGE_W - 1.3, 278, 80),
            stageProj(STAGE_W - 1.3, 222, 80),
        ], '#ca8a4b', null, 0);
    }

    // Architectural Glass Partition Panel helper
    function drawGlassPartition(x1, y1, x2, y2, height = 56, isDoor = false) {
        const pB1 = stageProj(x1, y1, 0);
        const pB2 = stageProj(x2, y2, 0);
        const pT1 = stageProj(x1, y1, height);
        const pT2 = stageProj(x2, y2, height);

        if (!isDoor) {
            // Frosted ice-glass pane
            drawQuadPoints([pB1, pB2, pT2, pT1], 'rgba(176, 209, 226, 0.17)', '#282f3a', 1.3);

            // Specular highlight stripe
            ctx.save();
            polyPath([pB1, pB2, pT2, pT1]);
            ctx.clip();
            ctx.strokeStyle = 'rgba(255, 255, 255, 0.34)';
            ctx.lineWidth = 6;
            ctx.beginPath();
            ctx.moveTo(pB1.x + (pB2.x - pB1.x) * 0.2, pT1.y);
            ctx.lineTo(pB1.x + (pB2.x - pB1.x) * 0.48, pB2.y);
            ctx.stroke();
            ctx.restore();

            // Center black vertical mullion
            const midB = stageProj((x1 + x2) * 0.5, (y1 + y2) * 0.5, 0);
            const midT = stageProj((x1 + x2) * 0.5, (y1 + y2) * 0.5, height);
            ctx.strokeStyle = 'rgba(38, 46, 56, 0.72)';
            ctx.lineWidth = 1;
            ctx.beginPath();
            ctx.moveTo(midB.x, midB.y);
            ctx.lineTo(midT.x, midT.y);
            ctx.stroke();
        } else {
            // Door header frame only so interior stays clear & inviting
            const pTrans1 = stageProj(x1, y1, height - 10);
            const pTrans2 = stageProj(x2, y2, height - 10);
            drawQuadPoints([pTrans1, pTrans2, pT2, pT1], 'rgba(176, 209, 226, 0.2)', '#282f3a', 1.2);
        }
    }

    // Open-Area Environmental Props (Tiered Trees, Wood Slat Lounge, Green Sofa, Activity Table, White Armchairs)
    function rectOverlapsRooms(rx, ry, rw, rd, mappedRooms) {
        return mappedRooms.some(
            (rm) =>
                rx < rm.sx + rm.sw + 8 &&
                rx + rw + 8 > rm.sx &&
                ry < rm.sy + rm.sd + 8 &&
                ry + rd + 8 > rm.sy
        );
    }

    function drawStageOpenAreaProps(mappedRooms, renderables) {
        // 1. Sculptural Central Tiered Planter Tree (Reference Centerpiece)
        const treeCandidates = [
            [365, 265],
            [185, 265],
            [565, 265],
            [380, 140],
            [380, 345], // guaranteed front courtyard fallback
        ];
        const chosenTree = treeCandidates.find(([tx, ty]) => !rectOverlapsRooms(tx - 26, ty - 20, 52, 42, mappedRooms)) || [380, 355];
        renderables.push({
            sortY: chosenTree[1] + 5,
            draw: () => drawSculpturalTree(chosenTree[0], chosenTree[1], 0.5, 1.08, true, stageProj),
        });

        // 2. Right Lounge Zone (Wood Slat Partition, Mounted TV, Green Sofa, Billiard/Activity Table, Floor Lamp)
        if (!rectOverlapsRooms(555, 145, 175, 195, mappedRooms)) {
            renderables.push({
                sortY: 165,
                draw: () => {
                    // Acoustic Wood Slat Screen
                    for (let s = 0; s < 14; s++) {
                        drawStageBox(578 + s * 9, 150, 0, 3.2, 4, 62, '#9a6e43', '#734d28', '#56381a', null);
                    }
                    // Mounted TV + Console
                    drawStageBox(612, 155, 26, 56, 4, 30, '#1e293b', '#0f172a', '#020617', '#475569');
                    drawStageBox(606, 160, 0, 68, 16, 14, '#8d6239', '#6e4a27', '#533619');
                },
            });
            renderables.push({
                sortY: 275,
                draw: () => {
                    // Light Cream Rug
                    drawFlatQuad(570, 215, 0.5, 155, 118, '#f4efe6', '#d8cfc0', 0.8, stageProj);
                    // Emerald Green Sofa
                    drawStageBox(600, 244, 0, 96, 28, 15, '#15803d', '#166534', '#14532d');
                    drawStageBox(600, 244, 15, 96, 9, 14, '#16a34a', '#15803d', '#14532d');
                    // Activity / Billiard Table
                    drawStageBox(624, 290, 0, 56, 30, 14, '#059669', '#6c4827', '#4d3219');
                    // Standing Floor Lamp
                    drawStageBox(708, 250, 0, 6, 6, 42, '#fef3c7', '#475569', '#334155', null);
                    drawStageBox(703, 245, 42, 16, 16, 10, '#fffbeb', '#f5e6c8', '#dfd0b2');
                },
            });
        }

        // 3. Left White Lounge Armchairs & Wooden Bookshelf
        if (!rectOverlapsRooms(32, 235, 165, 120, mappedRooms)) {
            renderables.push({
                sortY: 315,
                draw: () => {
                    drawFlatQuad(72, 255, 0.5, 88, 70, '#786e64', '#5c534a', 0.8, stageProj);
                    // Bookshelf
                    drawStageBox(38, 252, 0, 22, 62, 54, '#8a5d36', '#694423', '#4e3116');
                    // 2 White Lounge Armchairs
                    drawStageBox(96, 266, 0, 26, 24, 14, '#f8fafc', '#e2e8f0', '#cbd5e1');
                    drawStageBox(96, 300, 0, 26, 24, 14, '#f8fafc', '#e2e8f0', '#cbd5e1');
                },
            });
        }

        // 4. Corner Architectural Potted Plants (always visible without clipping)
        [
            [24, 345],
            [736, 342],
            [205, 348],
            [545, 348],
        ].forEach(([px, py]) => {
            renderables.push({
                sortY: py + 4,
                draw: () => drawSculpturalTree(px, py, 0.4, 0.9, false, stageProj),
            });
        });
    }

    // ==================== PROPERTI INTERIOR RUANGAN DI CUTAWAY STAGE ====================
    function drawStageRoomProps(room, sx, sy, sw, sd, timeSec) {
        const preset = room.props?.preset || 'classroom';
        const blink = Math.sin(timeSec * 5) > 0;

        // PC Workstation helper
        const drawPcBench = (dx, dy, glow = '#38bdf8') => {
            drawStageBox(dx, dy, 0, 28, 15, 12, '#8b613a', '#6c4928', '#52361c');
            drawStageBox(dx + 7, dy + 2, 12, 14, 3, 10, '#1e293b', glow, '#0f172a');
            // Matte black ergonomic chair
            drawStageBox(dx + 9, dy + 17, 0, 10, 9, 8, '#272c34', '#181b20', '#0f1216');
        };

        if (preset === 'computer_lab') {
            // Whiteboard back wall
            drawQuadPoints([
                stageProj(sx + sw * 0.2, sy + 2, 18),
                stageProj(sx + sw * 0.72, sy + 2, 18),
                stageProj(sx + sw * 0.72, sy + 2, 42),
                stageProj(sx + sw * 0.2, sy + 2, 42),
            ], '#f8fafc', '#64748b', 1);

            const cols = sw > 175 ? 3 : 2;
            const rows = sd > 95 ? 2 : 1;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const px = sx + 14 + c * 42;
                    const py = sy + 20 + r * 36;
                    if (px + 30 < sx + sw - 12 && py + 28 < sy + sd) {
                        drawPcBench(px, py, blink ? '#38bdf8' : '#22d3ee');
                    }
                }
            }
            // Server Rack
            if (sw > 110) {
                drawStageBox(sx + sw - 22, sy + 12, 0, 14, 14, 34, '#334155', '#1e293b', '#0f172a');
                drawFlatQuad(sx + sw - 19, sy + 16, 34.4, 6, 6, blink ? '#10b981' : '#38bdf8', null, 0, stageProj);
            }
        } else if (preset === 'executive' || preset === 'office') {
            // Cream Woven Rug + Executive Walnut Desk + Two Guest Armchairs (matching bottom-left corner of Image #1!)
            drawFlatQuad(sx + 10, sy + 14, 0.8, Math.max(40, sw - 20), Math.max(30, sd - 24), '#efe8dc', '#d6ccbc', 0.8, stageProj);
            drawStageBox(sx + 16, sy + 20, 0, Math.min(54, sw * 0.45), 18, 13, '#7d522d', '#5c3b1e', '#452b14');
            drawStageBox(sx + 28, sy + 23, 13, 16, 4, 11, '#1e293b', '#60a5fa', '#0f172a');
            // Visitor Chairs
            if (sd > 65) {
                drawStageBox(sx + 18, sy + 45, 0, 14, 12, 10, '#a66b3c', '#845027', '#633a1a');
                if (sw > 85) {
                    drawStageBox(sx + 40, sy + 45, 0, 14, 12, 10, '#a66b3c', '#845027', '#633a1a');
                }
            }
            // Side Sofa / Bookshelf
            if (sw > 140) {
                drawStageBox(sx + sw - 46, sy + 18, 0, 32, 16, 12, '#3b5249', '#2b3e36', '#1e2c26');
            }
        } else if (preset === 'library') {
            for (let b = 0; b < 2; b++) {
                const bx = sx + 12 + b * 48;
                if (bx + 36 < sx + sw) {
                    drawStageBox(bx, sy + 10, 0, 34, 12, 34, '#8a5d36', '#694423', '#4e3116');
                    drawStageBox(bx + 3, sy + 12, 18, 28, 9, 6, '#38bdf8', '#ef4444', '#facc15', null);
                }
            }
            drawFlatQuad(sx + 18, sy + sd * 0.46, 0.8, Math.max(40, sw - 36), sd * 0.4, '#ede6da', '#d4c9b8', 0.8, stageProj);
            drawStageBox(sx + 26, sy + sd * 0.54, 0, Math.min(82, sw - 52), 20, 12, '#c89e6c', '#a2794b', '#805c34');
        } else if (preset === 'mushola') {
            drawFlatQuad(sx + 8, sy + 8, 0.7, sw - 16, sd - 16, '#dbe9dc', '#88b38c', 0.8, stageProj);
            for (let s = 0; s < 3; s++) {
                const py = sy + 14 + s * 22;
                if (py + 16 < sy + sd - 6) {
                    drawFlatQuad(sx + 16, py, 0.9, Math.max(36, sw - 48), 14, '#10b981', '#a7f3d0', 0.9, stageProj);
                }
            }
            drawStageBox(sx + sw - 26, sy + 16, 0, 16, 20, 22, '#9a6e43', '#754e29', '#56381a');
        } else if (preset === 'aula') {
            drawStageBox(sx + 12, sy + 10, 0, sw - 24, 28, 10, '#d7b892', '#b08b60', '#8d6a41');
            drawStageBox(sx + sw * 0.44, sy + 16, 10, 16, 12, 14, '#7d522d', '#5c3b1e', '#452b14');
            for (let c = 0; c < 4; c++) {
                const cx = sx + 18 + c * Math.min(34, (sw - 36) / 4);
                drawStageBox(cx, sy + 52, 0, 14, 12, 9, '#334155', '#1e293b', '#0f172a');
            }
        } else if (preset === 'gym') {
            drawFlatQuad(sx + 14, sy + 16, 0.8, Math.max(40, sw * 0.4), 22, '#60a5fa', '#2563eb', 1, stageProj);
            drawStageBox(sx + sw * 0.55, sy + 18, 0, 28, 14, 14, '#334155', '#1e293b', '#0f172a');
        } else if (preset === 'sewing_lab') {
            for (let col = 0; col < 2; col++) {
                const px = sx + 16 + col * 48;
                if (px + 32 < sx + sw) {
                    drawStageBox(px, sy + 20, 0, 30, 16, 12, '#e2e8f0', '#94a3b8', '#64748b');
                    drawStageBox(px + 8, sy + 24, 12, 12, 7, 8, '#f8fafc', '#cbd5e1', '#475569');
                }
            }
        } else if (preset === 'storage') {
            drawStageBox(sx + 16, sy + 18, 0, 26, 20, 18, '#c89456', '#9f703a', '#7c5324');
            drawStageBox(sx + 50, sy + 22, 0, 22, 18, 22, '#b88547', '#8f622f', '#6d471e');
        } else {
            // Default Architectural Classroom: Kanban/Whiteboard on back wall, Walnut Teacher Desk, Clean Student Desks & Dark Chairs
            drawQuadPoints([
                stageProj(sx + sw * 0.18, sy + 2, 16),
                stageProj(sx + sw * 0.72, sy + 2, 16),
                stageProj(sx + sw * 0.72, sy + 2, 42),
                stageProj(sx + sw * 0.18, sy + 2, 42),
            ], '#ffffff', '#64748b', 1);
            // Tiny schedule post-its on whiteboard
            ['#fb923c', '#38bdf8', '#4ade80'].forEach((clr, idx) => {
                drawQuadPoints([
                    stageProj(sx + sw * (0.24 + idx * 0.14), sy + 2.4, 24),
                    stageProj(sx + sw * (0.34 + idx * 0.14), sy + 2.4, 24),
                    stageProj(sx + sw * (0.34 + idx * 0.14), sy + 2.4, 34),
                    stageProj(sx + sw * (0.24 + idx * 0.14), sy + 2.4, 34),
                ], clr, null, 0);
            });

            // Teacher Desk
            drawStageBox(sx + 14, sy + 16, 0, 32, 14, 12, '#8b613a', '#6c4928', '#52361c');

            // Student Desks Grid
            const cols = sw > 175 ? 3 : 2;
            const rows = sd > 85 ? 2 : 1;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const dx = sx + 54 + c * 36;
                    const dy = sy + 18 + r * 30;
                    if (dx + 22 < sx + sw - 10 && dy + 22 < sy + sd - 6) {
                        drawStageBox(dx, dy, 0, 22, 13, 10, '#c89e6c', '#9e7445', '#7a562e');
                        drawStageBox(dx + 5, dy + 14, 0, 11, 8, 7, '#272c34', '#181b20', '#0f1216');
                    }
                }
            }
        }

        // Potted plant right next to room entrance
        drawSculpturalTree(sx + sw - 12, sy + sd - 8, 0.5, 0.65, false, stageProj);
    }

    function drawStageRoomNpcs(room, sx, sy, sw, sd, timeSec) {
        if (!state.showNpcs) return;
        const preset = room.props?.preset || 'classroom';
        const palette = [
            { hair: '#1e293b', bottom: '#1e3a8a' },
            { hair: '#451a03', bottom: '#475569' },
            { hair: '#0f172a', bottom: '#1e3a8a' },
            { hair: '#78350f', bottom: '#475569' },
        ];

        if (preset === 'classroom') {
            const cols = sw > 175 ? 3 : 2;
            const rows = sd > 85 ? 2 : 1;
            let n = 0;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const dx = sx + 54 + c * 36;
                    const dy = sy + 18 + r * 30;
                    if (dx + 22 < sx + sw - 10 && dy + 22 < sy + sd - 6 && (r + c + room.id) % 3 !== 0) {
                        drawStudentNpc(dx + 11, dy + 20, 4, { ...palette[n % palette.length], activity: 'write', phase: n * 1.1 + room.id }, timeSec, false, 0.72, stageProj);
                        n++;
                    }
                }
            }
            const wt = (Math.sin(timeSec * 0.75 + room.id) + 1) * 0.5;
            drawStudentNpc(sx + 18 + wt * Math.min(44, sw * 0.3), sy + sd * 0.65, 1, { ...palette[1], activity: 'walk', phase: room.id }, timeSec, true, 0.72, stageProj);
        } else if (preset === 'computer_lab') {
            const cols = sw > 175 ? 3 : 2;
            const rows = sd > 95 ? 2 : 1;
            let n = 0;
            for (let r = 0; r < rows; r++) {
                for (let c = 0; c < cols; c++) {
                    const px = sx + 14 + c * 42;
                    const py = sy + 20 + r * 36;
                    if (px + 30 < sx + sw - 12 && py + 28 < sy + sd) {
                        drawStudentNpc(px + 14, py + 22, 4, { ...palette[n % palette.length], activity: 'type', phase: n * 1.3 + room.id }, timeSec, false, 0.72, stageProj);
                        n++;
                    }
                }
            }
        } else if (preset === 'library') {
            drawStudentNpc(sx + 38, sy + sd * 0.66, 2, { ...palette[0], activity: 'read', phase: 0.5 }, timeSec, false, 0.72, stageProj);
            const bt = (Math.sin(timeSec * 0.7 + room.id) + 1) * 0.5;
            drawStudentNpc(sx + 20 + bt * Math.max(20, sw - 50), sy + sd * 0.35, 1, { ...palette[3], activity: 'walk', phase: 2.1 }, timeSec, true, 0.72, stageProj);
        } else if (preset === 'mushola') {
            drawStudentNpc(sx + sw * 0.4, sy + sd * 0.42, 1, { ...palette[0], activity: 'pray', phase: 0.4 }, timeSec, false, 0.72, stageProj);
            drawStudentNpc(sx + sw * 0.6, sy + sd * 0.62, 1, { ...palette[2], activity: 'pray', phase: 1.2 }, timeSec, false, 0.72, stageProj);
        } else if (preset === 'aula') {
            drawStudentNpc(sx + sw * 0.48, sy + 28, 10, { ...palette[0], activity: 'speak', phase: 0.3 }, timeSec, false, 0.72, stageProj);
            for (let c = 0; c < 3; c++) {
                drawStudentNpc(sx + 24 + c * Math.min(34, sw * 0.22), sy + 58, 3, { ...palette[c % palette.length], activity: 'write', phase: c * 0.9 }, timeSec, false, 0.7, stageProj);
            }
        } else if (preset === 'gym') {
            const gt = (Math.sin(timeSec * 1.1 + room.id) + 1) * 0.5;
            drawStudentNpc(sx + 24 + gt * Math.max(20, sw - 48), sy + sd * 0.5, 1, { ...palette[0], sport: true, activity: 'exercise', phase: 0.6 }, timeSec, false, 0.72, stageProj);
        } else if (preset === 'sewing_lab') {
            for (let col = 0; col < 2; col++) {
                drawStudentNpc(sx + 28 + col * 48, sy + 36, 4, { ...palette[col], activity: 'type', phase: col * 1.4 }, timeSec, false, 0.72, stageProj);
            }
        }
    }

    // ==================== RENDER DETAIL GEDUNG PER LANTAI (CUTAWAY DIORAMA) ====================
    function renderBuildingFloor(timeSec) {
        const building = state.buildings.find((b) => Number(b.id) === Number(state.selectedBuildingId));
        if (!building) return;

        const roomLabels = [];
        const avatarLabels = [];

        // 1. Floor Slab + Herringbone Oak Flooring
        drawHerringboneOakFloor();

        // 2. Back, Left & Right Architectural Cutaway Walls + Cityscape Window
        drawArchitecturalShellWalls(timeSec);

        // 3. Map DB Rooms cleanly into Cutaway Stage Coordinates (sx: 24..736, sy: 24..358)
        const rooms = building.rooms.filter((r) => Number(r.floor) === Number(state.selectedFloor));
        const rawMaxX = Math.max(460, ...rooms.map((r) => (r.iso_x || 0) + (r.iso_w || 100) + 16));
        const rawMaxY = Math.max(440, ...rooms.map((r) => (r.iso_y || 0) + (r.iso_h || 90) + 16));

        const mappedRooms = rooms.map((room) => {
            const sx = 28 + ((room.iso_x || 0) / rawMaxX) * 704;
            const sy = 26 + ((room.iso_y || 0) / rawMaxY) * 324;
            const sw = Math.max(88, ((room.iso_w || 110) / rawMaxX) * 704);
            const sd = Math.max(66, ((room.iso_h || 90) / rawMaxY) * 324);
            return { room, sx, sy, sw, sd };
        });

        // 4. Depth-Sorted Renderables (Rooms + Open Area Sculptural Trees + Lounge Props)
        const renderables = [];
        drawStageOpenAreaProps(mappedRooms, renderables);

        mappedRooms.forEach(({ room, sx, sy, sw, sd }) => {
            renderables.push({
                sortY: sy + sd * 0.5,
                draw: () => {
                    const isSelected = Number(state.selectedRoomId) === Number(room.id) || (state.hoveredTarget?.type === 'room' && state.hoveredTarget.id === room.id);
                    const preset = room.props?.preset || 'classroom';
                    const isGlassRoom = preset === 'executive' || preset === 'office' || preset === 'computer_lab' || preset === 'library' || preset === 'classroom';

                    // Room Area Flooring / Acoustic Carpet Pad
                    const padFill = isSelected
                        ? 'rgba(219, 234, 254, 0.85)'
                        : preset === 'computer_lab' || preset === 'classroom'
                            ? 'rgba(100, 110, 125, 0.45)'
                            : 'rgba(245, 240, 232, 0.78)';
                    const floorQuad = drawFlatQuad(
                        sx,
                        sy,
                        0.4,
                        sw,
                        sd,
                        padFill,
                        isSelected ? '#2563eb' : 'rgba(120, 113, 108, 0.4)',
                        isSelected ? 2.4 : 1.1,
                        stageProj
                    );
                    state.hitRegions.push({ type: 'room', id: room.id, poly: floorQuad });

                    // Back & Side Glass Partitions (drawn before interior props for back, after for front edge)
                    if (isGlassRoom) {
                        drawGlassPartition(sx, sy, sx + sw, sy, 54, false);
                        if (sx > 380) {
                            drawGlassPartition(sx + sw, sy, sx + sw, sy + sd, 54, false);
                        } else {
                            drawGlassPartition(sx, sy, sx, sy + sd, 54, false);
                        }
                    } else {
                        // Warm Plaster Half-Wall Back + Side
                        drawStageBox(sx, sy, 0.4, sw, 4, 48, '#e8e2d7', '#d8d0c3', '#c8beb0', 'rgba(120,113,108,0.25)');
                    }

                    // Furniture & Student NPCs inside room
                    drawStageRoomProps(room, sx, sy, sw, sd, timeSec);
                    drawStageRoomNpcs(room, sx, sy, sw, sd, timeSec);

                    // Real Live Guru/Staff Avatars in this room
                    const roomAvatars = state.live.avatars.filter((a) => Number(a.room_id) === Number(room.id));
                    roomAvatars.forEach((av, idx) => {
                        const offsetX = roomAvatars.length > 1 ? (idx % 2 === 0 ? -24 : 24) : 0;
                        const offsetY = Math.floor(idx / 2) * 20;
                        const hit = drawCharacter(
                            sx + sw * 0.52 + offsetX,
                            sy + sd * 0.62 + offsetY,
                            1,
                            av,
                            idx,
                            timeSec,
                            false,
                            avatarLabels,
                            stageProj
                        );
                        state.hitRegions.push({ type: 'avatar', id: av.activity_id, circle: hit, data: av });
                    });

                    // Front-Side Transparent Glass Partition + Open Entrance Gap
                    if (isGlassRoom) {
                        if (sx > 380) {
                            drawGlassPartition(sx, sy, sx, sy + sd, 54, false);
                        } else {
                            drawGlassPartition(sx + sw, sy, sx + sw, sy + sd, 54, false);
                        }
                        // Front partition with center doorway cut out
                        const doorW = Math.min(40, sw * 0.35);
                        drawGlassPartition(sx, sy + sd, sx + (sw - doorW) * 0.5, sy + sd, 54, false);
                        drawGlassPartition(sx + (sw + doorW) * 0.5, sy + sd, sx + sw, sy + sd, 54, false);
                        drawGlassPartition(sx + (sw - doorW) * 0.5, sy + sd, sx + (sw + doorW) * 0.5, sy + sd, 54, true);
                    }

                    // Clean Floating Room Label Plaque
                    const tagPos = stageProj(sx + sw * 0.5, sy + sd, 2);
                    roomLabels.push({
                        cx: tagPos.x,
                        cy: tagPos.y + 10,
                        line1: `${room.code} • ${truncate(room.name, 16)}`,
                        line2: null,
                        accent: room.color || '#3b82f6',
                        active: isSelected,
                    });
                },
            });
        });

        renderables.sort((a, b) => a.sortY - b.sortY);
        renderables.forEach((item) => item.draw());

        // Pass 2: Floating White Speech Bubbles & Room Badges at Top Layer
        drawOverlayLabels([...roomLabels, ...avatarLabels]);
    }

    function pointInPoly(px, py, poly) {
        let inside = false;
        for (let i = 0, j = poly.length - 1; i < poly.length; j = i++) {
            const xi = poly[i].x;
            const yi = poly[i].y;
            const xj = poly[j].x;
            const yj = poly[j].y;
            const intersect = yi > py !== yj > py && px < ((xj - xi) * (py - yi)) / (yj - yi + 1e-9) + xi;
            if (intersect) inside = !inside;
        }
        return inside;
    }

    function findHitAt(mx, my) {
        for (let i = state.hitRegions.length - 1; i >= 0; i--) {
            const region = state.hitRegions[i];
            if (region.circle) {
                const dx = mx - region.circle.cx;
                const dy = my - region.circle.cy;
                if (dx * dx + dy * dy <= region.circle.r * region.circle.r) {
                    return region;
                }
            } else if (region.poly && pointInPoly(mx, my, region.poly)) {
                return region;
            }
        }
        return null;
    }

    function resizeCanvas() {
        const dpr = window.devicePixelRatio || 1;
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 540;
        if (canvas.width !== Math.floor(w * dpr) || canvas.height !== Math.floor(h * dpr)) {
            canvas.width = Math.floor(w * dpr);
            canvas.height = Math.floor(h * dpr);
        }
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    }

    function renderFrame(nowMs) {
        if (state.destroyed) return;
        resizeCanvas();
        const w = canvas.clientWidth || 960;
        const h = canvas.clientHeight || 540;

        // Warm Architectural Cream / Sand Studio Backdrop matching reference image
        const grad = ctx.createRadialGradient(w * 0.5, h * 0.3, 40, w * 0.5, h * 0.5, Math.max(w, h) * 0.85);
        grad.addColorStop(0, '#f7f4ee');
        grad.addColorStop(1, '#e6dfd4');
        ctx.fillStyle = grad;
        ctx.fillRect(0, 0, w, h);

        state.hitRegions = [];
        const timeSec = nowMs * 0.001;

        if (state.viewMode === 'campus') {
            renderSchoolOverview(timeSec);
        } else {
            renderBuildingFloor(timeSec);
        }

        state.animFrameId = requestAnimationFrame(renderFrame);
    }

    canvas.addEventListener('pointerdown', (e) => {
        state.dragging = true;
        state.dragMoved = false;
        state.lastPointerX = e.clientX;
        state.lastPointerY = e.clientY;
    });

    window.addEventListener('pointermove', (e) => {
        if (!state.dragging) return;
        const dx = e.clientX - state.lastPointerX;
        const dy = e.clientY - state.lastPointerY;
        if (Math.abs(dx) > 3 || Math.abs(dy) > 3) {
            state.dragMoved = true;
        }
        if (state.dragMoved) {
            state.panX += dx;
            state.panY += dy;
            state.lastPointerX = e.clientX;
            state.lastPointerY = e.clientY;
        }
    });

    window.addEventListener('pointerup', () => {
        state.dragging = false;
    });

    canvas.addEventListener('mousemove', (e) => {
        if (state.dragging) return;
        const rect = canvas.getBoundingClientRect();
        const hit = findHitAt(e.clientX - rect.left, e.clientY - rect.top);
        state.hoveredTarget = hit;
        canvas.style.cursor = hit ? 'pointer' : 'grab';
    });

    canvas.addEventListener('click', (e) => {
        if (state.dragMoved) return;
        const rect = canvas.getBoundingClientRect();
        const hit = findHitAt(e.clientX - rect.left, e.clientY - rect.top);
        if (!hit) return;

        if (hit.type === 'building') {
            onSelectBuilding(hit.id);
        } else if (hit.type === 'room') {
            state.selectedRoomId = hit.id;
            state.selectedAvatarId = null;
            onSelectRoom(hit.id);
        } else if (hit.type === 'avatar') {
            state.selectedAvatarId = hit.id;
            state.selectedRoomId = null;
            onSelectAvatar(hit.data);
        }
    });

    canvas.addEventListener('wheel', (e) => {
        e.preventDefault();
        const factor = e.deltaY < 0 ? 1.1 : 0.9;
        state.zoom = Math.min(2.4, Math.max(0.65, state.zoom * factor));
    }, { passive: false });

    state.animFrameId = requestAnimationFrame(renderFrame);

    return {
        setState(patch) {
            Object.assign(state, patch);
        },
        resetView() {
            state.zoom = 1;
            state.panX = 0;
            state.panY = 0;
        },
        zoomBy(factor) {
            state.zoom = Math.min(2.4, Math.max(0.65, state.zoom * factor));
        },
        destroy() {
            state.destroyed = true;
            if (state.animFrameId) cancelAnimationFrame(state.animFrameId);
        },
    };
}
