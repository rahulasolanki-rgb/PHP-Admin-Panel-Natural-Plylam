<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    http_response_code(403); exit;
}

$invoice_id = $_GET['id'] ?? null;
if (!$invoice_id) {
    http_response_code(400); exit;
}

$pdo = pdo_connect_mysql();

// Get Invoice Details
$stmt = $pdo->prepare("SELECT i.*, c.name as customerName, c.address as customerAddress, c.phone as customerPhone FROM invoices i JOIN customers c ON i.customer_id = c.id WHERE i.id = ?");
$stmt->execute([$invoice_id]);
$invoice = $stmt->fetch();

// Get Order Items
$stmt_items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$stmt_items->execute([$invoice['order_id']]);
$items = $stmt_items->fetchAll();

$company_info = get_company_info($pdo);
?>
<div class="flex items-start justify-between p-4 border-b">
    <div>
        <h3 class="text-lg font-bold text-gray-900">Invoice Details</h3>
        <p class="text-sm text-primary font-semibold"><?= htmlspecialchars($invoice['id']) ?></p>
    </div>
    <button onclick="closeInvoiceDetailModal()" class="p-2 rounded-full hover:bg-gray-100"><span class="material-symbols-outlined">close</span></button>
</div>

<div class="p-6 overflow-y-auto" id="invoice-pdf-content">
    <!-- Invoice Header -->
    <div class="flex justify-between items-start">
        <div>
            <h2 class="text-2xl font-bold text-primary"><?= htmlspecialchars($company_info['name']) ?></h2>
            <p class="text-sm text-gray-600"><?= htmlspecialchars($company_info['address']) ?></p>
        </div>
        <div class="text-right">
            <h3 class="text-xl font-semibold">INVOICE</h3>
            <p class="text-sm">#<?= htmlspecialchars($invoice['id']) ?></p>
        </div>
    </div>
    <!-- Customer & Date Info -->
    <div class="mt-8 grid grid-cols-2 gap-4 text-sm">
        <div>
            <p class="font-bold text-gray-800">Bill To:</p>
            <p><?= htmlspecialchars($invoice['customerName']) ?></p>
            <p><?= htmlspecialchars($invoice['customerAddress']) ?></p>
        </div>
        <div class="text-right">
            <p><span class="font-bold">Issue Date:</span> <?= date('d M, Y', strtotime($invoice['issue_date'])) ?></p>
            <p><span class="font-bold">Due Date:</span> <?= date('d M, Y', strtotime($invoice['due_date'])) ?></p>
        </div>
    </div>
    <!-- Items Table -->
    <div class="mt-6">
        <table class="min-w-full">
             <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Item</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
                <?php foreach($items as $item): ?>
                <tr>
                    <td class="px-4 py-3 text-sm"><?= htmlspecialchars($item['productName']) ?> (x<?= $item['quantity'] ?>)</td>
                    <td class="px-4 py-3 text-sm text-right">₹<?= number_format($item['quantity'] * $item['unitPrice']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <!-- Totals -->
    <div class="mt-6 flex justify-end">
        <div class="w-full max-w-sm space-y-2 text-sm">
            <div class="flex justify-between"><span class="text-gray-600">Subtotal:</span><span>₹<?= number_format($invoice['sub_total']) ?></span></div>
            <div class="flex justify-between"><span class="text-gray-600">CGST (9%):</span><span>₹<?= number_format($invoice['cgst']) ?></span></div>
            <div class="flex justify-between"><span class="text-gray-600">SGST (9%):</span><span>₹<?= number_format($invoice['sgst']) ?></span></div>
            <div class="flex justify-between font-bold text-lg border-t pt-2 mt-2"><span class="text-gray-900">Grand Total:</span><span class="text-primary">₹<?= number_format($invoice['grand_total']) ?></span></div>
        </div>
    </div>
</div>

<div class="p-4 bg-gray-50 border-t flex justify-end gap-3">
    <button onclick="downloadInvoiceAsPdf()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg">Download PDF</button>
    <button id="share-invoice-btn" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hidden">Share</button>
</div>

<script>
    const invoiceId = "<?= htmlspecialchars($invoice['id']) ?>";
    const shareBtn = document.getElementById('share-invoice-btn');

    async function generateInvoicePdf(outputType = 'save') {
        const { jsPDF } = window.jspdf;
        const element = document.getElementById('invoice-pdf-content');
        const canvas = await html2canvas(element, { scale: 2 });
        const imgData = canvas.toDataURL('image/png');
        
        const pdf = new jsPDF('p', 'mm', 'a4');
        const pdfWidth = pdf.internal.pageSize.getWidth();
        const pdfHeight = (canvas.height * pdfWidth) / canvas.width;
        
        pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
        
        if (outputType === 'save') {
            pdf.save(`Invoice-${invoiceId}.pdf`);
        } else if (outputType === 'blob') {
            return pdf.output('blob');
        }
    }

    async function downloadInvoiceAsPdf() {
        await generateInvoicePdf('save');
    }

    async function shareInvoice() {
        const pdfBlob = await generateInvoicePdf('blob');
        const pdfFile = new File([pdfBlob], `Invoice-${invoiceId}.pdf`, { type: 'application/pdf' });
        
        if (navigator.canShare && navigator.canShare({ files: [pdfFile] })) {
            await navigator.share({
                title: `Invoice ${invoiceId}`,
                files: [pdfFile],
            });
        } else {
            alert('Sharing not supported on this browser.');
        }
    }

    if (navigator.share) {
        shareBtn.classList.remove('hidden');
        shareBtn.addEventListener('click', shareInvoice);
    }
</script>