<template>
    <div class="workspace-page receipts-workspace">
        <div class="workspace-title receipt-page-heading">
            <div>
                <p class="eyebrow">JUSTIFICATIFS</p>
                <h1>Vos factures, simplement classées</h1>
                <p>
                    Importez une facture, vérifiez les passages détectés puis
                    associez-les à vos dépenses.
                </p>
            </div>
            <div class="receipt-actions">
                <label class="receipt-year-filter">
                    <span>Année</span>
                    <select v-model="year" class="quiet-button">
                        <option
                            v-for="value in years"
                            :key="value"
                            :value="value"
                        >
                            {{ value }}
                        </option>
                    </select>
                </label>
                <label
                    class="primary-action receipt-upload-button has-focus-ring"
                    :class="{ disabled: uploading }"
                >
                    <AppIcon name="upload" />
                    <span>{{
                        uploading
                            ? "Analyse en cours…"
                            : "Ajouter un justificatif"
                    }}</span>
                    <input
                        class="sr-only"
                        type="file"
                        accept="application/pdf"
                        :disabled="uploading"
                        @change="upload"
                    />
                </label>
            </div>
        </div>

        <div v-if="!personStore.activePerson" class="empty-workspace">
            <AppIcon name="users" />
            <h3>Sélectionnez une personne</h3>
            <p>
                Les justificatifs sont organisés séparément pour chaque
                déclarant.
            </p>
        </div>

        <template v-else>
            <p v-if="error && !attachLine" class="receipt-error" role="alert">
                {{ error }}
            </p>
            <p class="sr-only" role="status">{{ announcement }}</p>

            <ol
                class="receipt-steps"
                aria-label="Fonctionnement des justificatifs"
            >
                <li class="done">
                    <span aria-hidden="true">1</span
                    ><span class="sr-only">Étape 1, terminée :</span>
                    <div>
                        <strong>Importez</strong
                        ><small>Ajoutez votre facture PDF</small>
                    </div>
                </li>
                <li :class="{ done: documents.length > 0 }">
                    <span aria-hidden="true">2</span
                    ><span class="sr-only"
                        >Étape 2{{
                            documents.length > 0 ? ", terminée" : ""
                        }}
                        :</span
                    >
                    <div>
                        <strong>Vérifiez</strong
                        ><small>Contrôlez les passages détectés</small>
                    </div>
                </li>
                <li
                    :class="{
                        done:
                            selectedProgress.total > 0 &&
                            selectedProgress.remaining === 0,
                    }"
                >
                    <span aria-hidden="true">3</span
                    ><span class="sr-only"
                        >Étape 3{{
                            selectedProgress.total > 0 &&
                            selectedProgress.remaining === 0
                                ? ", terminée"
                                : ""
                        }}
                        :</span
                    >
                    <div>
                        <strong>Associez</strong
                        ><small>Reliez chaque passage à une dépense</small>
                    </div>
                </li>
            </ol>

            <div class="receipt-kpis">
                <div>
                    <span class="overview-icon blue"
                        ><AppIcon name="receipt"
                    /></span>
                    <p>
                        <strong>{{ total }}</strong><span
                            >justificatif{{ total > 1 ? "s" : "" }}</span
                        >
                    </p>
                </div>
                <div>
                    <span class="overview-icon mint"
                        ><AppIcon name="check"
                    /></span>
                    <p>
                        <strong>{{ completed }}</strong><span
                            >analyse{{ completed > 1 ? "s" : "" }} terminée{{
                                completed > 1 ? "s" : ""
                            }}</span
                        >
                    </p>
                </div>
                <div :class="{ attention: selectedProgress.remaining > 0 }">
                    <span class="overview-icon peach"
                        ><AppIcon name="alert"
                    /></span>
                    <p>
                        <strong>{{ selectedProgress.remaining }}</strong><span
                            >à traiter sur cette facture</span
                        >
                    </p>
                </div>
            </div>

            <div v-if="documents.length" class="receipt-browser">
                <aside
                    class="receipt-document-list"
                    aria-label="Factures importées"
                >
                    <header>
                        <div>
                            <p class="eyebrow">MES JUSTIFICATIFS</p>
                            <h3>
                                {{ total }} document{{ total > 1 ? "s" : "" }}
                            </h3>
                        </div>
                        <small>Sélectionnez une facture</small>
                    </header>
                    <InfiniteScrollList
                        :has-more="hasMore"
                        :loading="loading"
                        @load-more="loadMore"
                    >
                        <TransitionGroup
                            name="receipt-list"
                            tag="div"
                            class="receipt-document-stack"
                        >
                            <button
                                v-for="document in documents"
                                :key="document.id"
                                type="button"
                                class="receipt-document-item"
                                :class="{
                                    active: selected?.id === document.id,
                                }"
                                :aria-current="
                                    selected?.id === document.id
                                        ? 'true'
                                        : undefined
                                "
                                @click="selectDocument(document.id)"
                            >
                                <span class="document-file-icon"
                                    ><AppIcon name="receipt"
                                /></span>
                                <span class="document-copy">
                                    <strong>{{
                                        document.supplier || document.filename
                                    }}</strong>
                                    <small>{{ periodLabel(document) }}</small>
                                    <span
                                        class="document-status"
                                        :class="document.status"
                                        >{{
                                            statusLabel(document.status)
                                        }}</span
                                    >
                                </span>
                                <b>{{
                                    document.totalAmount == null
                                        ? "—"
                                        : formatAmount(document.totalAmount)
                                }}</b>
                            </button>
                        </TransitionGroup>
                        <template #loading
                            ><span class="receipt-loading-indicator"
                                ><i></i> Chargement…</span
                            ></template
                        >
                    </InfiniteScrollList>
                </aside>

                <section class="receipt-detail-panel">
                    <template v-if="selected">
                        <header class="receipt-detail-header">
                            <div>
                                <p class="eyebrow">
                                    {{ selected.supplier || "FACTURE" }} ·
                                    {{
                                        selected.invoiceNumber || "SANS NUMÉRO"
                                    }}
                                </p>
                                <h3>{{ selected.filename }}</h3>
                                <p>
                                    {{ selected.lines?.length || 0 }} passage{{
                                        (selected.lines?.length || 0) > 1
                                            ? "s"
                                            : ""
                                    }}
                                    détecté{{
                                        (selected.lines?.length || 0) > 1
                                            ? "s"
                                            : ""
                                    }}
                                </p>
                            </div>
                            <div class="receipt-detail-actions">
                                <button
                                    type="button"
                                    class="quiet-button"
                                    @click="openDocument(selected.id)"
                                >
                                    Voir le PDF
                                </button>
                                <button
                                    type="button"
                                    class="icon-danger-button"
                                    title="Supprimer la facture"
                                    aria-label="Supprimer la facture"
                                    @click="removeDocument(selected)"
                                >
                                    <span aria-hidden="true">×</span>
                                </button>
                            </div>
                        </header>

                        <p v-if="selected.errorMessage" class="receipt-error">
                            {{ selected.errorMessage }}
                        </p>

                        <div class="receipt-review-progress">
                            <div ref="progressSummary" tabindex="-1">
                                <span
                                    class="overview-icon"
                                    :class="
                                        selectedProgress.remaining
                                            ? 'peach'
                                            : 'mint'
                                    "
                                    ><AppIcon
                                        :name="
                                            selectedProgress.remaining
                                                ? 'alert'
                                                : 'check'
                                        "
                                /></span>
                                <span
                                    ><strong>{{
                                        selectedProgress.remaining
                                            ? `${selectedProgress.remaining} passage${selectedProgress.remaining > 1 ? "s" : ""} à traiter`
                                            : "Tout est rapproché"
                                    }}</strong
                                    ><small
                                        >{{ selectedProgress.matched }} sur
                                        {{ selectedProgress.total }} passage{{
                                            selectedProgress.total > 1
                                                ? "s"
                                                : ""
                                        }}
                                        associé{{
                                            selectedProgress.matched > 1
                                                ? "s"
                                                : ""
                                        }}</small
                                    ></span
                                >
                            </div>
                            <div
                                class="receipt-progress-track"
                                role="progressbar"
                                aria-label="Passages associés"
                                :aria-valuenow="selectedProgress.percent"
                                aria-valuemin="0"
                                aria-valuemax="100"
                            >
                                <span
                                    :style="{
                                        width: `${selectedProgress.percent}%`,
                                    }"
                                ></span>
                            </div>
                        </div>

                        <div class="receipt-line-toolbar">
                            <div
                                class="segmented-control"
                                role="group"
                                aria-label="Filtrer les passages"
                            >
                                <button
                                    type="button"
                                    :class="{ active: lineFilter === 'all' }"
                                    :aria-pressed="lineFilter === 'all'"
                                    @click="lineFilter = 'all'"
                                >
                                    Tous
                                    <span>{{ selectedProgress.total }}</span>
                                </button>
                                <button
                                    type="button"
                                    :class="{
                                        active: lineFilter === 'unmatched',
                                    }"
                                    :aria-pressed="lineFilter === 'unmatched'"
                                    @click="lineFilter = 'unmatched'"
                                >
                                    À traiter
                                    <span>{{
                                        selectedProgress.remaining
                                    }}</span>
                                </button>
                                <button
                                    type="button"
                                    :class="{
                                        active: lineFilter === 'matched',
                                    }"
                                    :aria-pressed="lineFilter === 'matched'"
                                    @click="lineFilter = 'matched'"
                                >
                                    Associés
                                    <span>{{ selectedProgress.matched }}</span>
                                </button>
                            </div>
                            <small
                                >{{ filteredLines.length }} résultat{{
                                    filteredLines.length > 1 ? "s" : ""
                                }}</small
                            >
                        </div>

                        <div class="receipt-lines-heading" aria-hidden="true">
                            <span>Passage</span><span>Montant</span
                            ><span>Rattachement</span>
                        </div>
                        <div class="receipt-lines-list">
                            <article
                                v-for="(line, index) in filteredLines"
                                :key="line.id"
                                class="receipt-line-card"
                                :class="{ resolved: isMatched(line) }"
                                :data-line-id="line.id"
                                tabindex="-1"
                                :aria-label="`Passage ${index + 1} du ${formatDate(line.date)}`"
                            >
                                <div class="receipt-line-route">
                                    <time :datetime="line.date"
                                        ><span>Passage {{ index + 1 }}</span
                                        >{{ formatDate(line.date) }}</time
                                    >
                                    <strong
                                        >{{
                                            line.departure ||
                                            "Départ non détecté"
                                        }}
                                        <span aria-hidden="true">→</span
                                        ><span class="sr-only">vers</span>
                                        {{
                                            line.arrival ||
                                            "Arrivée non détectée"
                                        }}</strong
                                    >
                                    <small v-if="line.distanceKm"
                                        >{{ line.distanceKm }} km</small
                                    >
                                </div>
                                <strong class="receipt-line-amount">{{
                                    formatAmount(line.amountTtc)
                                }}</strong>
                                <div class="receipt-line-match">
                                    <div
                                        v-if="activeMatch(line)"
                                        class="match-summary"
                                        :class="activeMatch(line)?.status"
                                    >
                                        <span class="match-status-dot"></span>
                                        <span>
                                            <strong>{{
                                                matchLabel(
                                                    activeMatch(line)!.status,
                                                )
                                            }}</strong>
                                            <small
                                                v-if="
                                                    activeMatch(line)?.expense
                                                "
                                                >{{
                                                    formatDate(
                                                        activeMatch(line)!
                                                            .expense!.date,
                                                    )
                                                }}
                                                ·
                                                {{
                                                    formatAmount(
                                                        activeMatch(line)!
                                                            .expense!.amount,
                                                    )
                                                }}</small
                                            >
                                            <small v-else
                                                >{{
                                                    activeMatch(line)!
                                                        .confidence
                                                }}
                                                % de confiance</small
                                            >
                                        </span>
                                    </div>
                                    <div v-else class="match-summary unmatched">
                                        <span class="match-status-dot"></span
                                        ><span
                                            ><strong>À associer</strong
                                            ><small
                                                >Aucune dépense liée</small
                                            ></span
                                        >
                                    </div>
                                    <div class="line-link-actions">
                                        <template
                                            v-if="
                                                activeMatch(line)?.status ===
                                                'suggested'
                                            "
                                        >
                                            <button
                                                type="button"
                                                class="compact-action success"
                                                @click="
                                                    review(
                                                        line,
                                                        activeMatch(line)!.id,
                                                        'confirm',
                                                    )
                                                "
                                            >
                                                Confirmer
                                            </button>
                                            <button
                                                type="button"
                                                class="compact-action"
                                                @click="
                                                    review(
                                                        line,
                                                        activeMatch(line)!.id,
                                                        'reject',
                                                    )
                                                "
                                            >
                                                Ignorer
                                            </button>
                                        </template>
                                        <button
                                            type="button"
                                            class="compact-action primary"
                                            @click="
                                                openAttachModal(
                                                    line,
                                                    $event.currentTarget as HTMLElement,
                                                )
                                            "
                                        >
                                            {{
                                                activeMatch(line)
                                                    ? "Changer"
                                                    : "Associer à une dépense"
                                            }}
                                        </button>
                                        <button
                                            v-if="
                                                activeMatch(line)?.status ===
                                                'confirmed'
                                            "
                                            type="button"
                                            class="compact-action"
                                            @click="
                                                review(
                                                    line,
                                                    activeMatch(line)!.id,
                                                    'detach',
                                                )
                                            "
                                        >
                                            Détacher
                                        </button>
                                    </div>
                                </div>
                            </article>
                            <div
                                v-if="filteredLines.length === 0"
                                class="receipt-filter-empty"
                            >
                                <span class="overview-icon mint"
                                    ><AppIcon name="check"
                                /></span>
                                <strong>Aucun passage dans cette vue</strong>
                                <p v-if="lineFilter === 'unmatched'">
                                    Tous les passages de cette facture sont
                                    associés.
                                </p>
                                <p v-else>Essayez un autre filtre.</p>
                            </div>
                        </div>
                    </template>
                    <div v-else class="receipt-detail-empty">
                        <span class="overview-icon blue"
                            ><AppIcon name="receipt"
                        /></span>
                        <h3>Sélectionnez une facture</h3>
                        <p>
                            Ses passages et leurs rapprochements apparaîtront
                            ici.
                        </p>
                    </div>
                </section>
            </div>

            <div
                v-if="!loading && documents.length === 0"
                class="empty-workspace receipt-empty-state"
            >
                <span class="overview-icon blue"
                    ><AppIcon name="receipt"
                /></span>
                <h3>Votre coffre est prêt</h3>
                <p>
                    Importez une facture Fulli au format PDF pour détecter
                    automatiquement ses passages.
                </p>
                <label class="primary-action cursor-pointer has-focus-ring"
                    ><span>Importer ma première facture</span
                    ><input
                        class="sr-only"
                        type="file"
                        accept="application/pdf"
                        @change="upload"
                /></label>
            </div>
        </template>

        <Transition name="modal-fade">
            <div
                v-if="attachLine"
                class="receipt-modal-backdrop"
                @click.self="closeAttachModal()"
            >
                <section
                    ref="attachModal"
                    class="receipt-attach-modal"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="attach-title"
                    @keydown="onAttachModalKeydown"
                >
                    <header>
                        <div>
                            <p class="eyebrow">ASSOCIER LE PASSAGE</p>
                            <h3 id="attach-title">
                                À quelle dépense correspond-il ?
                            </h3>
                            <p>
                                Choisissez une dépense existante ou créez-la
                                directement.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="modal-close-button"
                            aria-label="Fermer"
                            @click="closeAttachModal()"
                        >
                            <span aria-hidden="true">×</span>
                        </button>
                    </header>

                    <p v-if="error" class="receipt-error" role="alert">
                        {{ error }}
                    </p>

                    <div class="source-line-card">
                        <span
                            ><small>LIGNE DE FACTURE</small
                            ><strong>{{ formatDate(attachLine.date) }}</strong>
                            <p>
                                {{ attachLine.departure || "Départ inconnu" }} →
                                {{ attachLine.arrival || "Arrivée inconnue" }}
                            </p></span
                        >
                        <b>{{ formatAmount(attachLine.amountTtc) }}</b>
                    </div>

                    <label class="candidate-search"
                        ><AppIcon name="search" /><span class="sr-only"
                            >Rechercher une dépense</span
                        ><input
                            ref="candidateInput"
                            v-model="candidateSearch"
                            type="search"
                            placeholder="Rechercher une date, un trajet ou un montant"
                    /></label>
                    <p class="candidate-help">
                        Nous affichons les dépenses de péage proches de la date
                        et du montant détectés.
                    </p>

                    <div
                        v-if="candidateLoading"
                        class="candidate-loading"
                        role="status"
                    >
                        <span class="receipt-loading-indicator"
                            ><i></i> Recherche des dépenses…</span
                        >
                    </div>
                    <div v-else class="candidate-list">
                        <button
                            v-for="(candidate, index) in filteredCandidates"
                            :key="candidate.id"
                            type="button"
                            class="candidate-card"
                            :disabled="linkingExpenseId !== null"
                            @click="attach(candidate.id)"
                        >
                            <span class="candidate-rank" aria-hidden="true">{{
                                index + 1
                            }}</span>
                            <span class="candidate-copy"
                                ><strong>{{
                                    candidate.description || "Frais de péage"
                                }}</strong
                                ><small
                                    >{{ formatDate(candidate.date) }} ·
                                    {{
                                        candidate.departure || "Départ inconnu"
                                    }}
                                    →
                                    {{
                                        candidate.arrival || "Arrivée inconnue"
                                    }}</small
                                ><small
                                    v-if="candidate.reasons.length"
                                    class="candidate-reasons"
                                    >{{ candidate.reasons.join(" · ") }}</small
                                ></span
                            >
                            <b>{{ formatAmount(candidate.amount) }}</b>
                            <span
                                class="candidate-score"
                                :class="{ strong: candidate.score >= 80 }"
                                ><strong>{{ candidate.score }} %</strong
                                ><small>{{
                                    candidate.score >= 80
                                        ? "Très proche"
                                        : "À vérifier"
                                }}</small></span
                            >
                            <span class="candidate-select">{{
                                linkingExpenseId === candidate.id
                                    ? "Rattachement…"
                                    : "Choisir"
                            }}</span>
                        </button>
                        <div
                            v-if="filteredCandidates.length === 0"
                            class="empty-workspace compact"
                        >
                            <p>
                                Aucune dépense ne correspond à cette recherche.
                            </p>
                        </div>
                    </div>
                    <footer class="create-expense-footer">
                        <span
                            ><strong
                                >Vous ne trouvez pas la bonne dépense ?</strong
                            ><small
                                >Créez un frais de péage prérempli, il sera
                                automatiquement associé à ce passage.</small
                            ></span
                        >
                        <button
                            type="button"
                            class="primary-action create-expense-button"
                            :disabled="
                                creatingExpense ||
                                candidateLoading ||
                                linkingExpenseId !== null
                            "
                            @click="createExpenseFromLine"
                        >
                            {{
                                creatingExpense
                                    ? "Création…"
                                    : "Créer et associer"
                            }}
                        </button>
                    </footer>
                </section>
            </div>
        </Transition>
    </div>
</template>
<script setup lang="ts">
import {
    computed,
    nextTick,
    onBeforeUnmount,
    onMounted,
    ref,
    watch,
} from "vue";
import { usePersonStore } from "@/stores/personStore";
import { useConfirm } from "@/composables/useConfirm";
import { expenseApi } from "@/api/expenseApi";
import { extractApiError } from "@/utils/apiError";
import AppIcon from "@/components/ui/AppIcon.vue";
import InfiniteScrollList from "@/components/ui/InfiniteScrollList.vue";
import type {
    ReceiptDocument,
    ReceiptAnalysisStatus,
    ReceiptMatchStatus,
    ReceiptLine,
    ReceiptMatch,
    ReceiptExpenseCandidate,
} from "@/types";

const personStore = usePersonStore();
const attachLine = ref<ReceiptLine | null>(null);
const candidates = ref<ReceiptExpenseCandidate[]>([]);
const candidateSearch = ref("");
const candidateLoading = ref(false);
const linkingExpenseId = ref<string | null>(null);
const creatingExpense = ref(false);
const year = ref(new Date().getFullYear());
const years = Array.from(
    { length: 6 },
    (_, index) => new Date().getFullYear() - index,
);
const documents = ref<ReceiptDocument[]>([]);
const selected = ref<ReceiptDocument | null>(null);
const loading = ref(false);
const uploading = ref(false);
const error = ref<string | null>(null);
const page = ref(1);
const hasMore = ref(false);
const total = ref(0);
const lineFilter = ref<"all" | "unmatched" | "matched">("unmatched");
/** Message annoncé aux lecteurs d'écran après une action (région role="status"). */
const announcement = ref("");
const progressSummary = ref<HTMLElement | null>(null);
const attachModal = ref<HTMLElement | null>(null);
const candidateInput = ref<HTMLInputElement | null>(null);
/** Bouton qui a ouvert la fenêtre d'association : le focus y revient à la fermeture. */
let attachTrigger: HTMLElement | null = null;
// Une réponse n'est appliquée que si elle correspond encore à la dernière demande
// (changement d'année, de personne ou de facture pendant le chargement).
let loadSeq = 0;
let selectSeq = 0;
let candidateSeq = 0;
const { confirm } = useConfirm();

const completed = computed(
    () =>
        documents.value.filter((document) => document.status === "completed")
            .length,
);
const failed = computed(
    () =>
        documents.value.filter((document) => document.status === "failed")
            .length,
);
const isMatched = (line: ReceiptLine) =>
    activeMatch(line)?.status === "confirmed";
const selectedProgress = computed(() => {
    const lines = selected.value?.lines ?? [];
    const matched = lines.filter(isMatched).length;
    return {
        total: lines.length,
        matched,
        remaining: lines.length - matched,
        percent: lines.length ? Math.round((matched / lines.length) * 100) : 0,
    };
});
const filteredLines = computed(() => {
    const lines = selected.value?.lines ?? [];
    if (lineFilter.value === "matched") return lines.filter(isMatched);
    if (lineFilter.value === "unmatched")
        return lines.filter((line) => !isMatched(line));
    return lines;
});
const filteredCandidates = computed(() => {
    const search = candidateSearch.value.trim().toLocaleLowerCase("fr");
    if (!search) return candidates.value;
    return candidates.value.filter((candidate) =>
        [
            candidate.date,
            candidate.description,
            candidate.departure,
            candidate.arrival,
            String(candidate.amount),
        ].some((value) => value?.toLocaleLowerCase("fr").includes(search)),
    );
});

async function load(reset = false) {
    const current = ++loadSeq;
    if (!personStore.activePerson) {
        documents.value = [];
        selected.value = null;
        loading.value = false;
        return;
    }
    if (reset) {
        page.value = 1;
        documents.value = [];
        selected.value = null;
        ++selectSeq;
    }
    loading.value = true;
    // Un chargement de page suivante (défilement) n'efface pas une erreur pas encore lue.
    if (reset) error.value = null;
    try {
        const result = await expenseApi.getReceiptDocuments(
            personStore.activePerson.id,
            year.value,
            page.value,
        );
        if (current !== loadSeq) return;
        documents.value = reset
            ? result.items
            : [...documents.value, ...result.items];
        total.value = result.total;
        hasMore.value = result.hasMore;
        if (!selected.value && documents.value[0])
            await selectDocument(documents.value[0].id);
    } catch (caught) {
        if (current !== loadSeq) return;
        error.value = extractApiError(caught);
        // La page en échec sera redemandée au prochain défilement.
        if (!reset) page.value--;
    } finally {
        if (current === loadSeq) loading.value = false;
    }
}

function loadMore() {
    if (hasMore.value && !loading.value) {
        page.value++;
        void load();
    }
}

async function upload(event: Event) {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0];
    if (!file || !personStore.activePerson) return;
    uploading.value = true;
    error.value = null;
    try {
        const document = await expenseApi.uploadReceiptDocument(
            personStore.activePerson.id,
            file,
        );
        await load(true);
        await selectDocument(document.id);
    } catch (caught) {
        error.value = extractApiError(caught);
    } finally {
        uploading.value = false;
        input.value = "";
    }
}

/** Vrai si la facture demandée est chargée et affichée. */
async function selectDocument(id: string): Promise<boolean> {
    if (!personStore.activePerson) return false;
    const current = ++selectSeq;
    // Le filtre des passages n'est réinitialisé qu'en changeant de facture,
    // pas au rechargement qui suit une action sur un passage.
    const changed = selected.value?.id !== id;
    try {
        const document = await expenseApi.getReceiptDocument(
            id,
            personStore.activePerson.id,
        );
        if (current !== selectSeq) return false;
        selected.value = document;
        if (changed)
            lineFilter.value =
                selectedProgress.value.remaining > 0 ? "unmatched" : "all";
        return true;
    } catch (caught) {
        if (current === selectSeq) error.value = extractApiError(caught);
        return false;
    }
}

/**
 * Recharge la facture après une action sur un passage, annonce le résultat et
 * place le focus : sur le même passage s'il est encore affiché, sinon sur celui
 * qui a pris sa place, sinon sur le résumé de progression.
 */
async function refreshAfterLineAction(
    documentId: string,
    lineId: string,
    message: string,
) {
    // L'utilisateur a ouvert une autre facture pendant l'action : rien à recharger
    // ni à focaliser ici, l'action est enregistrée.
    if (selected.value?.id !== documentId) return;
    const previousIndex = filteredLines.value.findIndex(
        (line) => line.id === lineId,
    );
    if (!(await selectDocument(documentId))) {
        if (selected.value?.id === documentId)
            error.value = `${message.replace(/\.$/, "")}, mais l’affichage n’a pas pu être actualisé. Rechargez la page.`;
        return;
    }
    announce(message);
    await nextTick();
    const cards = Array.from(
        window.document.querySelectorAll<HTMLElement>(".receipt-line-card"),
    );
    const target =
        cards.find((card) => card.dataset.lineId === lineId) ??
        cards[Math.min(Math.max(previousIndex, 0), cards.length - 1)] ??
        progressSummary.value;
    target?.focus();
}

function announce(message: string) {
    // Vider puis remplir : un message identique au précédent est annoncé à nouveau.
    announcement.value = "";
    void nextTick(() => (announcement.value = message));
}

const reviewMessages = {
    confirm: "Rapprochement confirmé.",
    reject: "Suggestion ignorée.",
    detach: "Passage détaché de sa dépense.",
} as const;

async function review(
    line: ReceiptLine,
    matchId: string,
    action: "confirm" | "reject" | "detach",
) {
    if (!selected.value || !personStore.activePerson) return;
    const documentId = selected.value.id;
    error.value = null;
    try {
        await expenseApi.reviewReceiptMatch(
            documentId,
            matchId,
            personStore.activePerson.id,
            action === "confirm" ? "confirm" : "reject",
        );
        await refreshAfterLineAction(
            documentId,
            line.id,
            reviewMessages[action],
        );
    } catch (caught) {
        error.value = extractApiError(caught);
    }
}

const activeMatch = (line: ReceiptLine): ReceiptMatch | undefined =>
    line.matches.find((match) => match.status !== "rejected");

async function openAttachModal(line: ReceiptLine, trigger: HTMLElement) {
    if (!selected.value || !personStore.activePerson) return;
    const current = ++candidateSeq;
    // Le bouton cliqué, pas document.activeElement : Safari et Firefox (macOS)
    // ne donnent pas le focus à un bouton cliqué à la souris.
    attachTrigger = trigger;
    error.value = null;
    attachLine.value = line;
    candidates.value = [];
    candidateSearch.value = "";
    candidateLoading.value = true;
    void nextTick(() => candidateInput.value?.focus());
    try {
        const result = await expenseApi.getReceiptLineCandidates(
            selected.value.id,
            line.id,
            personStore.activePerson.id,
        );
        if (current === candidateSeq) candidates.value = result;
    } catch (caught) {
        if (current !== candidateSeq) return;
        error.value = extractApiError(caught);
        closeAttachModal({ force: true });
    } finally {
        if (current === candidateSeq) candidateLoading.value = false;
    }
}

/**
 * Ferme la fenêtre, sauf pendant un rattachement ou une création (sauf `force`).
 * Sans `restoreFocus`, l'appelant place lui-même le focus.
 */
function closeAttachModal({ restoreFocus = true, force = false } = {}) {
    if (!force && (linkingExpenseId.value || creatingExpense.value)) return;
    ++candidateSeq;
    attachLine.value = null;
    candidates.value = [];
    candidateLoading.value = false;
    const trigger = attachTrigger;
    attachTrigger = null;
    if (restoreFocus && trigger?.isConnected)
        void nextTick(() => trigger.focus());
}

function onAttachModalKeydown(event: KeyboardEvent) {
    if (event.key !== "Tab" || !attachModal.value) return;
    const focusable = Array.from(
        attachModal.value.querySelectorAll<HTMLElement>(
            "button:not(:disabled), input:not(:disabled), [href]",
        ),
    ).filter((element) => element.getClientRects().length > 0);
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (!first || !last) return;
    if (event.shiftKey && window.document.activeElement === first) {
        event.preventDefault();
        last.focus();
    } else if (!event.shiftKey && window.document.activeElement === last) {
        event.preventDefault();
        first.focus();
    }
}

async function attach(expenseId: string) {
    if (!selected.value || !attachLine.value || !personStore.activePerson)
        return;
    const lineId = attachLine.value.id;
    const documentId = selected.value.id;
    error.value = null;
    linkingExpenseId.value = expenseId;
    try {
        await expenseApi.attachReceiptLine(
            documentId,
            lineId,
            expenseId,
            personStore.activePerson.id,
        );
        linkingExpenseId.value = null;
        closeAttachModal({ restoreFocus: false });
        await refreshAfterLineAction(
            documentId,
            lineId,
            "Passage associé à la dépense.",
        );
    } catch (caught) {
        error.value = extractApiError(caught);
    } finally {
        linkingExpenseId.value = null;
    }
}

async function createExpenseFromLine() {
    if (!selected.value || !attachLine.value || !personStore.activePerson)
        return;
    const lineId = attachLine.value.id;
    const documentId = selected.value.id;
    error.value = null;
    creatingExpense.value = true;
    try {
        await expenseApi.createTollExpenseFromReceiptLine(
            documentId,
            lineId,
            personStore.activePerson.id,
        );
        creatingExpense.value = false;
        closeAttachModal({ restoreFocus: false });
        await refreshAfterLineAction(
            documentId,
            lineId,
            "Frais de péage créé et associé au passage.",
        );
    } catch (caught) {
        error.value = extractApiError(caught);
    } finally {
        creatingExpense.value = false;
    }
}

async function openDocument(id: string) {
    if (!personStore.activePerson) return;
    try {
        const blob = await expenseApi.downloadReceiptDocument(
            id,
            personStore.activePerson.id,
        );
        window.open(URL.createObjectURL(blob), "_blank", "noopener");
    } catch (caught) {
        error.value = extractApiError(caught);
    }
}

async function removeDocument(document: ReceiptDocument) {
    if (!personStore.activePerson) return;
    const lines = document.lines?.length ?? 0;
    const confirmed = await confirm({
        title: "Supprimer cette facture ?",
        message: lines
            ? `La facture ${document.supplier || document.filename} et ses ${lines} passage${lines > 1 ? "s" : ""} seront supprimés, avec leurs rapprochements. Les dépenses elles-mêmes sont conservées.`
            : `La facture ${document.supplier || document.filename} sera supprimée.`,
        confirmLabel: "Supprimer la facture",
    });
    if (!confirmed) return;
    error.value = null;
    try {
        await expenseApi.deleteReceiptDocument(
            document.id,
            personStore.activePerson.id,
        );
        await load(true);
        announce("Facture supprimée.");
        await nextTick();
        // Le bouton supprimé n'existe plus : focus sur la facture désormais affichée.
        (
            window.document.querySelector<HTMLElement>(
                ".receipt-document-item.active",
            ) ??
            window.document.querySelector<HTMLElement>(
                ".receipt-upload-button input",
            )
        )?.focus();
    } catch (caught) {
        error.value = extractApiError(caught);
    }
}

function onKeydown(event: KeyboardEvent) {
    if (event.key === "Escape" && attachLine.value) closeAttachModal();
}

const formatAmount = (value: number) =>
    new Intl.NumberFormat("fr-FR", {
        style: "currency",
        currency: "EUR",
    }).format(value);
const formatDate = (value: string) =>
    new Intl.DateTimeFormat("fr-FR").format(new Date(`${value}T12:00:00`));
const periodLabel = (document: ReceiptDocument) =>
    document.periodStart && document.periodEnd
        ? `${formatDate(document.periodStart)} – ${formatDate(document.periodEnd)}`
        : formatDate(document.createdAt.slice(0, 10));
const statusLabel = (status: ReceiptAnalysisStatus) =>
    ({
        pending: "En attente",
        processing: "Analyse",
        completed: "Analysée",
        failed: "À vérifier",
    })[status];
const matchLabel = (status: ReceiptMatchStatus) =>
    ({ suggested: "Suggestion", confirmed: "Rattaché", rejected: "Rejeté" })[
        status
    ];

watch(
    () => personStore.activePerson?.id,
    () => void load(true),
    { immediate: true },
);
watch(year, () => void load(true));
onMounted(() => window.addEventListener("keydown", onKeydown));
onBeforeUnmount(() => window.removeEventListener("keydown", onKeydown));
</script>
