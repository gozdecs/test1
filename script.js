const DEFAULT_SECTORS = [
    { id: "ileri-muhendislik", name: "Ileri Muhendislik Teknolojileri", icon: "gears" },
    { id: "savunma", name: "Savunma Sanayii Teknolojileri", icon: "shield" },
    { id: "havacilik-uzay", name: "Havacilik ve Uzay Teknolojileri", icon: "satellite" },
    { id: "denizcilik", name: "Denizcilik Teknolojileri", icon: "ship" },
    { id: "endustriyel-tasarim", name: "Endustriyel Tasarim Teknolojileri", icon: "desktop" },
    { id: "saglik", name: "Saglik Bilimleri Teknolojileri", icon: "heartbeat" },
    { id: "ileri-elektronik", name: "Ileri Elektronik Teknolojileri", icon: "chip" },
    { id: "enerji", name: "Enerji Teknolojileri", icon: "wind" },
    { id: "ileri-malzeme", name: "Ileri Malzeme Teknolojileri", icon: "flask" },
    { id: "diger", name: "Diger", icon: "grid" }
];

const ICON_CLASS_MAP = {
    gears: "fa-solid fa-gears",
    shield: "fa-solid fa-shield-halved",
    satellite: "fa-solid fa-satellite",
    ship: "fa-solid fa-ship",
    desktop: "fa-solid fa-desktop",
    heartbeat: "fa-solid fa-heart-pulse",
    chip: "fa-solid fa-microchip",
    wind: "fa-solid fa-wind",
    flask: "fa-solid fa-flask",
    grid: "fa-solid fa-border-all"
};

const sectorNavElement = document.getElementById("sectorNav");
const selectedSectorNameElement = document.getElementById("selectedSectorName");
const selectedSectorCountElement = document.getElementById("selectedSectorCount");
const companyGridElement = document.getElementById("companyGrid");

const state = {
    sectors: [],
    companies: [],
    selectedSectorId: ""
};

function normalizeText(value) {
    return String(value ?? "").trim();
}

function normalizeKey(value) {
    return normalizeText(value).toLowerCase();
}

function slugify(value) {
    return normalizeText(value)
        .toLowerCase()
        .replaceAll("ç", "c")
        .replaceAll("ğ", "g")
        .replaceAll("ı", "i")
        .replaceAll("ö", "o")
        .replaceAll("ş", "s")
        .replaceAll("ü", "u")
        .replace(/[^a-z0-9]+/g, "-")
        .replace(/^-+|-+$/g, "");
}

function escapeHtml(value) {
    return String(value ?? "")
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#39;");
}

function toSafeUrl(value) {
    const rawValue = normalizeText(value);
    if (!rawValue) {
        return "";
    }

    try {
        const prepared = /^https?:\/\//i.test(rawValue) ? rawValue : `https://${rawValue}`;
        const url = new URL(prepared);
        if (url.protocol === "http:" || url.protocol === "https:") {
            return url.toString();
        }
    } catch (error) {
        return "";
    }

    return "";
}

function countCompaniesBySector(companies) {
    const counts = new Map();
    for (const company of companies) {
        counts.set(company.sectorId, (counts.get(company.sectorId) ?? 0) + 1);
    }
    return counts;
}

function normalizeData(rawData) {
    const rawSectors = Array.isArray(rawData?.sectors) && rawData.sectors.length > 0 ? rawData.sectors : DEFAULT_SECTORS;
    const sectors = [];
    const sectorIdSet = new Set();

    for (const rawSector of rawSectors) {
        const name = normalizeText(rawSector.name || rawSector.title || rawSector.sector);
        const id = normalizeText(rawSector.id) || slugify(name) || `sector-${sectors.length + 1}`;

        if (sectorIdSet.has(id)) {
            continue;
        }

        sectors.push({
            id,
            name: name || id,
            icon: normalizeText(rawSector.icon) || "grid"
        });
        sectorIdSet.add(id);
    }

    const sectorNameToId = new Map(sectors.map((sector) => [normalizeKey(sector.name), sector.id]));
    const rawCompanies = Array.isArray(rawData?.companies) ? rawData.companies : [];
    const companies = [];

    for (const rawCompany of rawCompanies) {
        const name = normalizeText(rawCompany.name || rawCompany.companyName || rawCompany.firmaAdi || rawCompany.firma_adi);
        if (!name) {
            continue;
        }

        const sectorLabel = normalizeText(rawCompany.sector || rawCompany.sectorName || rawCompany.sektor);
        let sectorId = normalizeText(rawCompany.sectorId || rawCompany.sector_id);

        if (!sectorId && sectorLabel) {
            sectorId = sectorNameToId.get(normalizeKey(sectorLabel)) || "";
        }

        if (!sectorId && sectorLabel) {
            sectorId = slugify(sectorLabel);
            if (!sectorIdSet.has(sectorId)) {
                sectors.push({
                    id: sectorId,
                    name: sectorLabel,
                    icon: "grid"
                });
                sectorIdSet.add(sectorId);
                sectorNameToId.set(normalizeKey(sectorLabel), sectorId);
            }
        }

        if (!sectorId && sectors.length > 0) {
            sectorId = sectors[0].id;
        }

        companies.push({
            name,
            sectorId,
            description: normalizeText(rawCompany.description || rawCompany.aciklama),
            city: normalizeText(rawCompany.city || rawCompany.sehir),
            website: toSafeUrl(rawCompany.website || rawCompany.web || rawCompany.url)
        });
    }

    return { sectors, companies };
}

function getIconClass(iconKey) {
    return ICON_CLASS_MAP[iconKey] || ICON_CLASS_MAP.grid;
}

function renderSectors() {
    const counts = countCompaniesBySector(state.companies);

    sectorNavElement.innerHTML = state.sectors
        .map((sector) => {
            const count = counts.get(sector.id) ?? 0;
            const isActive = state.selectedSectorId === sector.id;

            return `
                <button type="button" class="sector-item${isActive ? " active" : ""}" data-sector-id="${escapeHtml(sector.id)}" aria-pressed="${isActive}">
                    <span class="sector-icon-wrap"><i class="${getIconClass(sector.icon)}"></i></span>
                    <span class="sector-name">${escapeHtml(sector.name)}</span>
                    <span class="sector-count-badge">${count} firma</span>
                </button>
            `;
        })
        .join("");

    const buttons = sectorNavElement.querySelectorAll(".sector-item");
    buttons.forEach((button) => {
        button.addEventListener("click", () => {
            state.selectedSectorId = button.dataset.sectorId || "";
            renderSectors();
            renderCompanies();
        });
    });
}

function renderCompanies() {
    const selectedSector = state.sectors.find((sector) => sector.id === state.selectedSectorId);
    const filteredCompanies = state.companies.filter((company) => company.sectorId === state.selectedSectorId);

    selectedSectorNameElement.textContent = selectedSector ? selectedSector.name : "Sektor bulunamadi";
    selectedSectorCountElement.textContent = `${filteredCompanies.length} firma`;

    if (filteredCompanies.length === 0) {
        companyGridElement.innerHTML = `
            <div class="empty-state">
                Bu sektorde henuz firma kaydi yok.
            </div>
        `;
        return;
    }

    companyGridElement.innerHTML = filteredCompanies
        .map((company) => {
            const description = company.description || "Aciklama bilgisi bulunmuyor.";
            const cityText = company.city ? `<span class="company-city">${escapeHtml(company.city)}</span>` : "";
            const websiteText = company.website
                ? `<a class="company-link" href="${escapeHtml(company.website)}" target="_blank" rel="noopener noreferrer">Web sitesi</a>`
                : "";

            return `
                <article class="company-card">
                    <h3>${escapeHtml(company.name)}</h3>
                    <p>${escapeHtml(description)}</p>
                    <div class="company-meta">
                        ${cityText}
                        ${websiteText}
                    </div>
                </article>
            `;
        })
        .join("");
}

async function loadData() {
    try {
        const response = await fetch("data/firms.json", { cache: "no-store" });
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const rawData = await response.json();
        return normalizeData(rawData);
    } catch (error) {
        console.warn("Firma verisi okunamadi. Varsayilan sektorler kullanilacak.", error);
        return {
            sectors: [...DEFAULT_SECTORS],
            companies: []
        };
    }
}

async function init() {
    const data = await loadData();
    state.sectors = data.sectors;
    state.companies = data.companies;

    const counts = countCompaniesBySector(state.companies);
    state.selectedSectorId = state.sectors.find((sector) => (counts.get(sector.id) ?? 0) > 0)?.id || state.sectors[0]?.id || "";

    renderSectors();
    renderCompanies();
}

init();
