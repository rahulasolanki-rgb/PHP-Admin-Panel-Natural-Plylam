<?php
$stmt = $pdo->query("
    SELECT i.*, c.name as customerName, o.pricing_type as order_pricing_type 
    FROM invoices i 
    JOIN customers c ON i.customer_id = c.id
    JOIN orders o ON o.id = i.order_id 
    ORDER BY i.issue_date DESC");
$invoices = $stmt->fetchAll();
$paid_result = $_GET['paid'] ?? null;
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <?php if ($paid_result !== null): ?>
        <div class="mb-4 rounded-lg border px-4 py-3 text-sm <?= $paid_result === '1' ? 'border-green-200 bg-green-50 text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200' : 'border-red-200 bg-red-50 text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200' ?>">
            <?= $paid_result === '1' ? 'Invoice marked as paid.' : 'Could not update invoice payment status.' ?>
        </div>
    <?php endif; ?>
    <div class="space-y-4">
    <?php foreach($invoices as $invoice): ?>
        <?php 
        $status_color = $invoice['status'] == 'Paid' ? 'bg-green-100 text-green-800 dark:bg-green-900/50 dark:text-green-300' : ($invoice['status'] == 'Overdue' ? 'bg-red-100 text-red-800 dark:bg-red-900/50 dark:text-red-300' : 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/50 dark:text-yellow-300');
        ?>
        <div onclick="openInvoiceDetailModal('<?= $invoice['id'] ?>')" class="bg-white rounded-xl border border-gray-200 shadow-sm p-4 hover:border-primary cursor-pointer transition-all dark:bg-gray-800 dark:border-gray-700 dark:hover:border-primary">
            <div class="flex justify-between items-start">
                <div>
                    <p class="font-bold text-primary"><?= htmlspecialchars($invoice['id']) ?></p>
                    <p class="text-sm text-gray-700 dark:text-gray-300"><?= htmlspecialchars($invoice['customerName']) ?></p>
                    <p class="text-xs text-gray-500 dark:text-gray-400"><?= get_pricing_type_label($invoice['pricing_type'] ?: $invoice['order_pricing_type']) ?></p>
                </div>
                <span class="text-xs font-semibold px-2 py-1 rounded-full <?= $status_color ?>"><?= htmlspecialchars($invoice['status']) ?></span>
            </div>
            <div class="mt-4 flex justify-between items-center">
                <div>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Issued: <?= date('d M, Y', strtotime($invoice['issue_date'])) ?></p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Due: <?= date('d M, Y', strtotime($invoice['due_date'])) ?></p>
                </div>
                <p class="text-lg font-bold text-gray-900 dark:text-gray-100">₹<?= number_format($invoice['grand_total']) ?></p>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>

<!-- Invoice Detail Modal -->
<div id="invoice-detail-modal" class="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm hidden items-center justify-center">
    <div id="invoice-detail-content" class="bg-white rounded-xl shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col dark:bg-gray-800">
        <!-- Content loaded via AJAX -->
    </div>
</div>

<script>
    const detailModal = document.getElementById('invoice-detail-modal');
    const detailModalContent = document.getElementById('invoice-detail-content');

    function executeInlineScripts(container) {
        const scripts = container.querySelectorAll('script');
        scripts.forEach((oldScript) => {
            const newScript = document.createElement('script');
            if (oldScript.src) {
                newScript.src = oldScript.src;
            } else {
                newScript.textContent = oldScript.textContent;
            }
            document.body.appendChild(newScript);
            oldScript.remove();
        });
    }

    async function openInvoiceDetailModal(invoiceId) {
        detailModal.classList.remove('hidden');
        detailModal.classList.add('flex');
        detailModalContent.innerHTML = '<div class="p-8 text-center dark:text-gray-300">Loading...</div>';
        
        try {
            const response = await fetch(`actions/get_invoice_details.php?id=${invoiceId}`);
            const html = await response.text();
            detailModalContent.innerHTML = html;
            executeInlineScripts(detailModalContent);
        } catch (e) {
            detailModalContent.innerHTML = '<div class="p-8 text-center text-red-500">Failed to load invoice details.</div>';
        }
    }

    function closeInvoiceDetailModal() {
        detailModal.classList.add('hidden');
        detailModal.classList.remove('flex');
    }
</script>