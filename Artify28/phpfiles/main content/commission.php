<?php

$stats = [
    'new'       => ['value' => 0, 'note' => '+0 today'],
    'progress'  => ['value' => 0, 'note' => '0 due this week'],
    'completed' => ['value' => 0, 'note' => '+0 this month'],
    'earned'    => ['value' => 0, 'note' => 'vs. last month'],
];

$columns = [
    'new' => [
        'label'  => 'New',
        'total'  => 0,
        'orders' => [],
    ],
    'wip' => [
        'label'  => 'WIP',
        'total'  => 0,
        'orders' => [],
    ],
    'complete' => [
        'label'  => 'Complete',
        'total'  => 0,
        'orders' => [],
    ],
];

/* ---------- Sample order (delete this block when you use real orders) ---------- */

$columns['new']['orders'][] = [
    'title'   => 'Sample Chibi Commission',
    'price'   => 25,
    'client'  => 'Sample Client',
    'due'     => '2026-12-11',
    'payment' => 'Unpaid',
    'service' => 'Chibi',
    'tags'    => 'Sample, Chibi',
    'image'   => '',
];

// Count the orders in each column
foreach ($columns as $key => $column) {
    $columns[$key]['total'] = count($column['orders']);
}

$stats['new']['value']       = $columns['new']['total'];
$stats['progress']['value']  = $columns['wip']['total'];
$stats['completed']['value'] = $columns['complete']['total'];

function cm_escape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function cm_money($value) {
    return '$ ' . number_format((float) $value);
}

?>


    <div class="cm-head">

        <div>
            <h1>Commission</h1>
            <p>Track every order from New to Complete.</p>
        </div>

        <div class="cm-head-actions">

            <button type="button" class="cm-btn cm-btn-ghost" id="cmExport">
                Export
            </button>

        </div>

    </div>

    <section class="cm-stats">

        <div class="cm-stat">
            <span class="cm-stat-icon cm-ic-pink">
                <i class="fa-regular fa-user"></i>
            </span>
            <div>
                <small>New requests</small>
                <b id="cmStatNew"><?= str_pad((string) $stats['new']['value'], 2, '0', STR_PAD_LEFT) ?></b>
                <em class="cm-note-pink"><?= cm_escape($stats['new']['note']) ?></em>
            </div>
        </div>

        <div class="cm-stat">
            <span class="cm-stat-icon cm-ic-orange">
                <i class="fa-regular fa-clock"></i>
            </span>
            <div>
                <small>In progress</small>
                <b id="cmStatProgress"><?= str_pad((string) $stats['progress']['value'], 2, '0', STR_PAD_LEFT) ?></b>
                <em class="cm-note-orange"><?= cm_escape($stats['progress']['note']) ?></em>
            </div>
        </div>

        <div class="cm-stat">
            <span class="cm-stat-icon cm-ic-yellow">
                <i class="fa-solid fa-check"></i>
            </span>
            <div>
                <small>Completed</small>
                <b id="cmStatCompleted"><?= str_pad((string) $stats['completed']['value'], 2, '0', STR_PAD_LEFT) ?></b>
                <em class="cm-note-green"><?= cm_escape($stats['completed']['note']) ?></em>
            </div>
        </div>

        <div class="cm-stat">
            <span class="cm-stat-icon cm-ic-green">
                <i class="fa-solid fa-dollar-sign"></i>
            </span>
            <div>
                <small>Earned this month</small>
                <b>$ <?= str_pad((string) $stats['earned']['value'], 3, '0', STR_PAD_LEFT) ?></b>
                <em class="cm-note-muted"><?= cm_escape($stats['earned']['note']) ?></em>
            </div>
        </div>

    </section>

    <div class="cm-toolbar">

        <div class="cm-filters" id="cmFilters">
            <button type="button" class="cm-chip active" data-mode="all">All</button>
            <button type="button" class="cm-chip" data-mode="service">By Service</button>
            <button type="button" class="cm-chip" data-mode="payment">Payment</button>
            <button type="button" class="cm-chip" data-mode="tags">Tags</button>
        </div>

        <button type="button" class="cm-sort" id="cmSort">
            Sort: Due date
            <i class="fa-solid fa-arrow-up-short-wide" id="cmSortIcon"></i>
        </button>

    </div>

    <div class="cm-subfilters" id="cmSub" hidden></div>

    <div class="cm-board">

        <?php foreach ($columns as $key => $column): ?>

            <section class="cm-col" data-status="<?= cm_escape($key) ?>">

                <header class="cm-col-head">

                    <span class="cm-badge cm-badge-<?= cm_escape($key) ?>">
                        <i></i>
                        <?= cm_escape($column['label']) ?>
                    </span>

                    <span class="cm-col-count">
                        <?= (int) $column['total'] ?> orders
                    </span>

                </header>

                <div class="cm-list">

                    <div class="cm-empty"<?= empty($column['orders']) ? '' : ' hidden' ?>>
                        <i class="fa-regular fa-folder-open"></i>
                        <span>No orders here yet</span>
                    </div>

                        <?php foreach ($column['orders'] as $i => $order): ?>

                            <?php
                                $isDone   = $key === 'complete';
                                $dueLabel = ($isDone ? 'Done ' : 'Due ') . date('M j', strtotime($order['due']));
                                $initial  = strtoupper(substr($order['client'], 0, 1));
                                $paid     = $order['payment'] === 'Paid';
                            ?>

                            <article
                                class="cm-card"
                                data-status="<?= cm_escape($key) ?>"
                                data-title="<?= cm_escape($order['title']) ?>"
                                data-price="<?= cm_escape($order['price']) ?>"
                                data-client="<?= cm_escape($order['client']) ?>"
                                data-due="<?= cm_escape($order['due']) ?>"
                                data-payment="<?= cm_escape($order['payment']) ?>"
                                data-service="<?= cm_escape($order['service']) ?>"
                                data-tags="<?= cm_escape($order['tags']) ?>"
                            >

                                <div class="cm-thumb cm-thumb-<?= ($i % 4) + 1 ?>">
                                    <?php if (!empty($order['image'])): ?>
                                    <img
                                        src="<?= cm_escape($order['image']) ?>"
                                        alt="<?= cm_escape($order['title']) ?>"
                                        onerror="this.style.display='none'"
                                    >
                                    <?php endif; ?>
                                </div>

                                <div class="cm-card-body">

                                    <div class="cm-row">
                                        <strong><?= cm_escape($order['title']) ?></strong>
                                        <span class="cm-price"><?= cm_money($order['price']) ?></span>
                                    </div>

                                    <div class="cm-client">
                                        <span class="cm-client-avatar"><?= cm_escape($initial) ?></span>
                                        <?= cm_escape($order['client']) ?>
                                    </div>

                                    <?php if (isset($order['progress'])): ?>
                                        <div class="cm-progress">
                                            <span style="width: <?= (int) $order['progress'] ?>%"></span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="cm-row cm-foot">

                                        <span class="cm-due">
                                            <i class="fa-regular fa-clock"></i>
                                            <span class="cm-due-text"><?= cm_escape($dueLabel) ?></span>
                                        </span>

                                        <span class="cm-pay <?= $paid ? 'cm-pay-paid' : 'cm-pay-unpaid' ?>">
                                            <?= cm_escape($order['payment']) ?>
                                        </span>

                                    </div>


                                    <div class="cm-actions">
                                        <button type="button"
                                            class="cm-status cm-status-pending<?= $key === 'wip' ? ' active' : '' ?>"
                                            data-move="wip">
                                            <i class="fa-regular fa-clock"></i>
                                            Pending
                                        </button>

                                        <button type="button"
                                            class="cm-status cm-status-complete<?= $key === 'complete' ? ' active' : '' ?>"
                                            data-move="complete">
                                            <i class="fa-solid fa-check"></i>
                                            Complete
                                        </button>
                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>


                </div>

            </section>

        <?php endforeach; ?>

    </div>

<script>
(function () {

    const chips   = document.querySelectorAll('.cm-chip');
    const cards   = Array.from(document.querySelectorAll('.cm-card'));
    const lists   = document.querySelectorAll('.cm-list');
    const subBox  = document.getElementById('cmSub');
    const sortBtn = document.getElementById('cmSort');
    const sortIco = document.getElementById('cmSortIcon');
    const exportBtn = document.getElementById('cmExport');

    let mode = 'all';
    let value = null;
    let ascending = true;


    function valuesFor(card, currentMode) {
        if (currentMode === 'tags') {
            return card.dataset.tags.split(',').map(t => t.trim()).filter(Boolean);
        }
        return [card.dataset[currentMode]];
    }

    function applyFilter() {
        cards.forEach(card => {
            const show =
                mode === 'all' ||
                value === null ||
                valuesFor(card, mode).includes(value);

            card.style.display = show ? '' : 'none';
        });
    }

    function buildSubFilters() {
        subBox.innerHTML = '';

        if (mode === 'all') {
            subBox.hidden = true;
            return;
        }

        const options = [...new Set(cards.flatMap(card => valuesFor(card, mode)))];

        options.forEach(option => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'cm-sub';
            button.textContent = option;

            button.addEventListener('click', () => {
                const alreadyActive = button.classList.contains('active');

                subBox.querySelectorAll('.cm-sub').forEach(b => b.classList.remove('active'));

                value = alreadyActive ? null : option;

                if (!alreadyActive) {
                    button.classList.add('active');
                }

                applyFilter();
            });

            subBox.appendChild(button);
        });

        subBox.hidden = false;
    }

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            chips.forEach(item => item.classList.remove('active'));
            chip.classList.add('active');

            mode = chip.dataset.mode;
            value = null;

            buildSubFilters();
            applyFilter();
        });
    });


    sortBtn.addEventListener('click', () => {
        ascending = !ascending;

        sortIco.className = ascending
            ? 'fa-solid fa-arrow-up-short-wide'
            : 'fa-solid fa-arrow-down-wide-short';

        lists.forEach(list => {
            const items = Array.from(list.querySelectorAll('.cm-card'));

            items.sort((a, b) => {
                const result = a.dataset.due.localeCompare(b.dataset.due);
                return ascending ? result : -result;
            });

            items.forEach(item => list.appendChild(item));
        });
    });


    /* ---------- Pending / Complete buttons ---------- */

    function updateCounts() {
        const totals = {};

        document.querySelectorAll('.cm-col').forEach(col => {
            const total = col.querySelectorAll('.cm-card').length;

            totals[col.dataset.status] = total;
            col.querySelector('.cm-col-count').textContent = total + ' orders';
            col.querySelector('.cm-empty').hidden = total > 0;
        });

        const pad = number => String(number).padStart(2, '0');

        document.getElementById('cmStatNew').textContent = pad(totals.new);
        document.getElementById('cmStatProgress').textContent = pad(totals.wip);
        document.getElementById('cmStatCompleted').textContent = pad(totals.complete);
    }

    document.querySelectorAll('.cm-status').forEach(button => {
        button.addEventListener('click', () => {
            const card = button.closest('.cm-card');
            const status = button.dataset.move;

            document.querySelector('.cm-col[data-status="' + status + '"] .cm-list')
                .appendChild(card);

            card.dataset.status = status;

            card.querySelectorAll('.cm-status').forEach(item =>
                item.classList.toggle('active', item === button)
            );

            const due = new Date(card.dataset.due + 'T00:00:00')
                .toLocaleDateString('en-US', { month: 'short', day: 'numeric' });

            card.querySelector('.cm-due-text').textContent =
                (status === 'complete' ? 'Done ' : 'Due ') + due;

            updateCounts();
        });
    });


    exportBtn.addEventListener('click', () => {
        const rows = [['Title', 'Price', 'Client', 'Due', 'Payment', 'Service', 'Status']];

        cards.forEach(card => {
            rows.push([
                card.dataset.title,
                card.dataset.price,
                card.dataset.client,
                card.dataset.due,
                card.dataset.payment,
                card.dataset.service,
                card.dataset.status
            ]);
        });

        const csv = rows
            .map(row => row.map(cell => '"' + String(cell).replace(/"/g, '""') + '"').join(','))
            .join('\n');

        const link = document.createElement('a');
        link.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
        link.download = 'commissions.csv';
        link.click();
        URL.revokeObjectURL(link.href);
    });

})();
</script>