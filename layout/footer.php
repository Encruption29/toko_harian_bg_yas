<?php $sqlLogs = $_SESSION['sql_history'] ?? []; ?>
                <div class="card sql-console-card mt-5">
                    <div class="card-header sql-console-header d-flex justify-content-between align-items-center py-2 px-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="rounded-circle bg-success d-inline-block" style="width: 8px; height: 8px;"></span>
                            <span class="small fw-semibold font-mono">
                                Live SQL Query Monitor
                            </span>
                            <span class="badge bg-secondary text-dark ms-1"><?= count($sqlLogs) ?> queries</span>
                        </div>
                        <button class="btn btn-sm btn-outline-light py-0 px-2" type="button" data-bs-toggle="collapse" data-bs-target="#sqlMonitorBody">
                            Toggle
                        </button>
                    </div>
                    <div class="collapse show" id="sqlMonitorBody">
                        <div class="card-body p-3" style="max-height: 360px; overflow-y: auto;">
                            <?php if (empty($sqlLogs)): ?>
                                <div class="text-secondary small font-mono">Tidak ada eksekusi query pada sesi ini.</div>
                            <?php else: ?>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach ($sqlLogs as $idx => $log): ?>
                                        <?php
                                        $badgeStyle = match ($log['type']) {
                                            'SELECT' => 'background:#0284c7;color:#fff;',
                                            'INSERT' => 'background:#059669;color:#fff;',
                                            'UPDATE' => 'background:#d97706;color:#fff;',
                                            'DELETE' => 'background:#e11d48;color:#fff;',
                                            default  => 'background:#475569;color:#fff;',
                                        };
                                        ?>
                                        <div class="sql-query-item">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge border-0" style="<?= $badgeStyle ?>"><?= $log['type'] ?></span>
                                                    <span class="text-secondary small font-mono tabular-nums">#<?= $idx + 1 ?> &bull; <?= $log['time'] ?> ms</span>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-dark border border-secondary py-0 px-2 small" onclick="copySql(this)">
                                                    Salin
                                                </button>
                                            </div>
                                            <pre class="mb-0" style="white-space: pre-wrap;"><?= e($log['sql']) ?></pre>
                                            <?php if (!empty($log['trigger'])): ?>
                                                <div class="mt-2 pt-1 border-top border-secondary border-opacity-25 small text-warning font-mono">
                                                    <i class="bi bi-lightning-charge-fill me-1"></i><?= e($log['trigger']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function copySql(btn) {
    const sqlText = btn.closest('.sql-query-item').querySelector('pre').innerText;
    navigator.clipboard.writeText(sqlText);
    const oldText = btn.innerText;
    btn.innerText = 'Tersalin!';
    setTimeout(() => btn.innerText = oldText, 1200);
}
</script>
</body>
</html>