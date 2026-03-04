<?php
session_start();
require_once '../config/base_path.php';
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['user'])) {
    http_response_code(403);
    echo "Unauthorized";
    exit;
}

$order_id = $_GET['id'] ?? null;
if (!$order_id) {
    http_response_code(400);
    echo "Bad Request";
    exit;
}

$pdo = pdo_connect_mysql();
$order = get_order_details($pdo, $order_id);
$customer = get_customer_by_name($pdo, $order['customerName']);
$order_images = get_order_images($pdo, $order_id);
$current_user = $_SESSION['user'];

// Permission checks for actions
$can_approve = ($order['status'] == 'Created' && in_array($current_user['role'], ['Sales Person', 'Manager', 'Super Admin']));
$can_invoice = ($order['status'] == 'Approved' && in_array($current_user['role'], ['Manager', 'Super Admin']));

?>
<!-- Modal Header -->
<div class="flex items-start justify-between p-4 border-b dark:border-gray-700">
    <div>
        <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Order Details</h3>
        <p class="text-sm text-primary font-semibold"><?= htmlspecialchars($order['id']) ?></p>
    </div>
    <button onclick="closeModal()" title="Close" class="p-2 rounded-full hover:bg-gray-100 dark:hover:bg-gray-700 dark:text-gray-300"><span class="material-symbols-outlined">close</span></button>
</div>
<!-- Modal Body -->
<div class="p-6 overflow-y-auto" id="order-pdf-content">
    <div class="grid grid-cols-2 gap-4 text-sm dark:text-gray-300">
        <div>
            <p class="font-bold">Customer:</p>
            <p><?= htmlspecialchars($customer['name']) ?></p>
            <p><?= htmlspecialchars($customer['address']) ?></p>
            <p><?= htmlspecialchars($customer['phone']) ?></p>
        </div>
        <div class="text-right">
             <p><span class="font-bold">Date:</span> <?= date('d M, Y', strtotime($order['order_date'])) ?></p>
             <p><span class="font-bold">Status:</span> <span class="font-semibold px-2 py-1 rounded-full <?= get_order_status_class($order['status']) ?>"><?= htmlspecialchars($order['status']) ?></span></p>
             <p><span class="font-bold">Pricing Type:</span> <?= get_pricing_type_label($order['pricing_type'] ?? 1) ?></p>
        </div>
    </div>
    <div class="mt-6">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700/50">
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Item</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Qty</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Price</th>
                    <th class="px-4 py-2 text-right text-xs font-medium text-gray-500 uppercase dark:text-gray-400">Total</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 dark:bg-gray-800 dark:divide-gray-700">
            <?php foreach($order['items'] as $item): ?>
                <tr>
                    <td class="px-4 py-3 text-sm text-gray-800 dark:text-gray-200"><?= htmlspecialchars($item['productName']) ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right dark:text-gray-400"><?= $item['quantity'] ?></td>
                    <td class="px-4 py-3 text-sm text-gray-600 text-right dark:text-gray-400">₹<?= number_format($item['unitPrice']) ?></td>
                    <td class="px-4 py-3 text-sm text-gray-800 font-semibold text-right dark:text-gray-200">₹<?= number_format($item['quantity'] * $item['unitPrice']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="mt-4 flex justify-end">
        <div class="w-full max-w-xs text-right">
            <p class="text-lg font-bold dark:text-gray-100">Total: ₹<?= number_format($order['amount']) ?></p>
        </div>
    </div>

    <div class="mt-8 border-t pt-5 dark:border-gray-700">
        <div class="flex items-center justify-between mb-3">
            <h4 class="text-base font-bold text-gray-800 dark:text-gray-100">Order Images</h4>
        </div>

        <form action="<?= BASE_PATH ?>/actions/upload_order_image.php" method="POST" enctype="multipart/form-data" class="mb-4 flex flex-wrap items-center gap-3">
            <input type="hidden" name="order_id" value="<?= htmlspecialchars($order['id']) ?>">
            <input type="file" name="image" accept="image/*" required class="text-sm text-gray-700 dark:text-gray-300">
            <button type="submit" class="px-3 py-2 text-sm font-medium text-white bg-primary rounded-lg">Upload Image</button>
        </form>

        <?php if (empty($order_images)): ?>
            <p class="text-sm text-gray-500 dark:text-gray-400">No images uploaded for this order yet.</p>
        <?php else: ?>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                <?php foreach($order_images as $img): ?>
                    <a href="<?= BASE_PATH ?>/<?= htmlspecialchars($img['image_path']) ?>" target="_blank" class="block border rounded-lg overflow-hidden dark:border-gray-700">
                        <img src="<?= BASE_PATH ?>/<?= htmlspecialchars($img['image_path']) ?>" alt="Order image" class="w-full h-28 object-cover">
                        <div class="px-2 py-1 bg-gray-50 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">
                            <?= htmlspecialchars($img['uploaded_by_name'] ?: 'User') ?>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
<!-- Modal Footer -->
<div class="p-4 bg-gray-50 border-t flex flex-wrap justify-end gap-3 dark:bg-gray-800/50 dark:border-gray-700">
    <?php if ($can_approve): ?>
        <a href="<?= BASE_PATH ?>/actions/update_order_status.php?id=<?= $order['id'] ?>&status=Approved" class="px-4 py-2 text-sm font-medium text-white bg-purple-600 rounded-lg">Approve Order</a>
    <?php endif; ?>
    <?php if ($can_invoice): ?>
        <a href="<?= BASE_PATH ?>/actions/update_order_status.php?id=<?= $order['id'] ?>&status=Invoiced" onclick="alert('Invoice generated successfully!');" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg">Generate Invoice</a>
    <?php endif; ?>
    <button onclick="downloadOrderAsPdf()" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">Download PDF</button>
    <button id="share-order-btn" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hidden dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">Share</button>
</div>

<script>
(function () {
    const orderId = "<?= htmlspecialchars($order['id']) ?>";
    const shareOrderBtn = document.getElementById('share-order-btn');

    async function generatePdf(outputType = 'save') {
        if (!window.jspdf || !window.html2canvas) {
            alert('PDF tools are still loading. Please try again in a moment.');
            return null;
        }

        const { jsPDF } = window.jspdf;
        const element = document.getElementById('order-pdf-content');
        const canvas = await html2canvas(element, { scale: 2 });
        const imgData = canvas.toDataURL('image/png');

        const pdf = new jsPDF('p', 'mm', 'a4');
        const pdfWidth = pdf.internal.pageSize.getWidth();
        const pdfHeight = (canvas.height * pdfWidth) / canvas.width;

        pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);

        if (outputType === 'save') {
            pdf.save(`Order-${orderId}.pdf`);
            return null;
        }

        if (outputType === 'blob') {
            return pdf.output('blob');
        }

        return null;
    }

    window.downloadOrderAsPdf = async function downloadOrderAsPdf() {
        await generatePdf('save');
    };

    async function shareOrder() {
        const pdfBlob = await generatePdf('blob');
        if (!pdfBlob) {
            return;
        }

        const pdfFile = new File([pdfBlob], `Order-${orderId}.pdf`, { type: 'application/pdf' });

        if (navigator.canShare && navigator.canShare({ files: [pdfFile] })) {
            try {
                await navigator.share({
                    title: `Order ${orderId}`,
                    text: `Here is the order document for ${orderId}.`,
                    files: [pdfFile],
                });
            } catch (error) {
                console.error('Sharing failed:', error);
            }
        } else {
            alert('Sharing not supported on this browser.');
        }
    }

    if (navigator.share && shareOrderBtn) {
        shareOrderBtn.classList.remove('hidden');
        shareOrderBtn.addEventListener('click', shareOrder);
    }
})();
</script>
