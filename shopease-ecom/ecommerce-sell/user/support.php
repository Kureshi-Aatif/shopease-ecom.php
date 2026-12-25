<?php
require_once '../includes/auth_user.php';
$pageTitle = 'Customer Support — ' . SITE_NAME;

$submitted = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $category = trim($_POST['category'] ?? 'General');

    if (!empty($subject) && !empty($message)) {
        $ticketId = 'SUP-' . strtoupper(substr(md5(uniqid()), 0, 6));
        setFlash('success', "Your support ticket #$ticketId has been successfully submitted! Our support team will reply within 24 hours.");
        redirect('support.php');
    } else {
        $error = 'Please fill in both the subject and message details.';
    }
}
?>
<?php include '../includes/header.php'; ?>
<?php include '../includes/navbar.php'; ?>

<!-- Support Hero -->
<section style="background: linear-gradient(135deg, var(--dark) 0%, var(--primary) 100%); color: #fff; padding: 50px 0 40px; text-align: center;" class="reveal reveal-up">
    <div class="container">
        <h1 style="font-size: 2.4rem; font-weight: 900; margin-bottom: 10px;"><i class="fas fa-headset" style="color:var(--accent);"></i> How can we help you?</h1>
        <p style="font-size: 1.1rem; opacity: 0.85; max-width: 600px; margin: 0 auto;">Our dedicated customer support team is available 24/7 to assist you with your orders, products, and inquiries.</p>
    </div>
</section>

<div class="container" style="padding: 40px 20px 60px;">

    <!-- Quick Contact Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <div class="card reveal reveal-up" data-delay="100" style="padding: 24px; text-align: center; border-radius: 16px;">
            <div style="width: 56px; height: 56px; background: #eef2ff; color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin: 0 auto 16px;">
                <i class="fas fa-phone-alt"></i>
            </div>
            <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--dark);">Phone Support</h3>
            <p style="color: var(--gray-600); font-size: 0.9rem; margin: 6px 0 12px;">Mon–Sat, 9am to 6pm IST</p>
            <a href="tel:+919876543210" style="font-weight: 800; font-size: 1.05rem; color: var(--primary);">+91 98765 43210</a>
        </div>

        <div class="card reveal reveal-up" data-delay="200" style="padding: 24px; text-align: center; border-radius: 16px;">
            <div style="width: 56px; height: 56px; background: #dcfce7; color: var(--success); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin: 0 auto 16px;">
                <i class="fas fa-envelope"></i>
            </div>
            <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--dark);">Email Support</h3>
            <p style="color: var(--gray-600); font-size: 0.9rem; margin: 6px 0 12px;">Get a response in under 4 hours</p>
            <a href="mailto:support@shopease.com" style="font-weight: 800; font-size: 1.05rem; color: var(--success);">support@shopease.com</a>
        </div>

        <div class="card reveal reveal-up" data-delay="300" style="padding: 24px; text-align: center; border-radius: 16px;">
            <div style="width: 56px; height: 56px; background: #fef3c7; color: var(--warning); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; margin: 0 auto 16px;">
                <i class="fas fa-comments"></i>
            </div>
            <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--dark);">Live Support</h3>
            <p style="color: var(--gray-600); font-size: 0.9rem; margin: 6px 0 12px;">Interactive Assistant Chat</p>
            <button onclick="toggleSupportWidget()" class="btn-primary btn-sm" style="margin: 0 auto;">Start Chat Now</button>
        </div>
    </div>

    <!-- Main Support Form & FAQs Grid -->
    <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 32px;" class="support-grid">
        
        <!-- Contact Ticket Form -->
        <div class="card reveal reveal-left" style="padding: 30px; border-radius: 16px;">
            <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--dark); margin-bottom: 6px;"><i class="fas fa-paper-plane" style="color:var(--primary);"></i> Submit a Support Ticket</h2>
            <p style="color: var(--gray-400); font-size: 0.9rem; margin-bottom: 24px;">Fill out the form below and our team will get back to you immediately.</p>

            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="support.php">
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i> Full Name</label>
                        <input type="text" class="form-control" value="<?= htmlspecialchars($currentUser['full_name']) ?>" readonly style="background:var(--gray-100)">
                    </div>
                    <div class="form-group">
                        <label><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" readonly style="background:var(--gray-100)">
                    </div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-tag"></i> Inquiry Category</label>
                    <select name="category" class="form-control">
                        <option value="Order Tracking & Status">Order Tracking & Status</option>
                        <option value="Product Details & Compatibility">Product Details & Compatibility</option>
                        <option value="Returns & Refund Request">Returns & Refund Request</option>
                        <option value="Payment & Billing Issue">Payment & Billing Issue</option>
                        <option value="Technical Website Support">Technical Website Support</option>
                    </select>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-heading"></i> Subject <span class="req">*</span></label>
                    <input type="text" name="subject" class="form-control" placeholder="Brief summary of your issue..." required>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-align-left"></i> Detailed Message <span class="req">*</span></label>
                    <textarea name="subject_body" name="message" class="form-control" placeholder="Please describe your issue or question in detail..." rows="5" required></textarea>
                </div>

                <button type="submit" class="btn-primary btn-block" style="padding: 14px; font-size: 1rem;">
                    <i class="fas fa-paper-plane"></i> Submit Ticket
                </button>
            </form>
        </div>

        <!-- FAQs Accordion -->
        <div class="reveal reveal-right">
            <h2 style="font-size: 1.4rem; font-weight: 800; color: var(--dark); margin-bottom: 16px;"><i class="fas fa-question-circle" style="color:var(--accent);"></i> Frequently Asked Questions</h2>
            
            <div style="display: flex; flex-direction: column; gap: 12px;">
                <details class="card" style="padding: 16px 20px; border-radius: 12px; cursor: pointer;">
                    <summary style="font-weight: 700; color: var(--dark); outline: none;">How do I track my order status?</summary>
                    <p style="margin-top: 10px; font-size: 0.9rem; color: var(--gray-600); line-height: 1.6;">You can track all your orders directly in your account under <a href="orders.php">My Orders</a>. Once shipped, tracking reference numbers are updated in real time.</p>
                </details>

                <details class="card" style="padding: 16px 20px; border-radius: 12px; cursor: pointer;">
                    <summary style="font-weight: 700; color: var(--dark); outline: none;">What is the return and refund policy?</summary>
                    <p style="margin-top: 10px; font-size: 0.9rem; color: var(--gray-600); line-height: 1.6;">We offer a 7-day hassle-free return policy on all eligible items. Refunds are processed back to your original payment method within 3–5 business days.</p>
                </details>

                <details class="card" style="padding: 16px 20px; border-radius: 12px; cursor: pointer;">
                    <summary style="font-weight: 700; color: var(--dark); outline: none;">What payment methods do you accept?</summary>
                    <p style="margin-top: 10px; font-size: 0.9rem; color: var(--gray-600); line-height: 1.6;">We accept Cash on Delivery (COD), UPI (Google Pay, PhonePe, Paytm), Credit/Debit Cards, and Net Banking for all domestic orders.</p>
                </details>

                <details class="card" style="padding: 16px 20px; border-radius: 12px; cursor: pointer;">
                    <summary style="font-weight: 700; color: var(--dark); outline: none;">Can I modify or cancel my order?</summary>
                    <p style="margin-top: 10px; font-size: 0.9rem; color: var(--gray-600); line-height: 1.6;">Orders can be cancelled before they reach 'Shipped' status. Visit your <a href="orders.php">Orders page</a> or contact support immediately.</p>
                </details>
            </div>
        </div>

    </div>

</div>

<!-- Support Chat Floating Widget HTML -->
<div id="supportChatWidget" style="position: fixed; bottom: 24px; right: 24px; z-index: 2500; display: none; width: 340px; background: #fff; border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.25); overflow: hidden; border: 1px solid var(--gray-300);" class="reveal zoom-in active">
    <div style="background: var(--dark); color: #fff; padding: 16px; display: flex; align-items: center; justify-content: space-between;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <div style="width: 10px; height: 10px; background: var(--success); border-radius: 50%;"></div>
            <strong style="font-size: 0.95rem;">ShopEase Support Bot</strong>
        </div>
        <button onclick="toggleSupportWidget()" style="background: none; border: none; color: #fff; font-size: 1.2rem; cursor: pointer;">&times;</button>
    </div>
    <div style="padding: 16px; height: 260px; overflow-y: auto; background: var(--gray-100); font-size: 0.88rem; display: flex; flex-direction: column; gap: 10px;" id="chatMsgContainer">
        <div style="background: #fff; padding: 10px 14px; border-radius: 12px 12px 12px 0; max-width: 85%; box-shadow: 0 2px 6px rgba(0,0,0,0.05);">
            Hello <?= htmlspecialchars($currentUser['full_name']) ?>! 👋 How can I assist you today? Select an option below or type your message.
        </div>
    </div>
    <div style="padding: 10px; background: #fff; border-top: 1px solid var(--gray-200); display: flex; gap: 6px;">
        <input type="text" id="chatInput" placeholder="Type your query..." style="flex: 1; border: 1px solid var(--gray-300); border-radius: 20px; padding: 8px 14px; font-size: 0.85rem;" onkeypress="if(event.key==='Enter') sendChatMessage()">
        <button onclick="sendChatMessage()" class="btn-primary" style="padding: 8px 14px; border-radius: 20px; font-size: 0.85rem;"><i class="fas fa-paper-plane"></i></button>
    </div>
</div>

<!-- Floating Action Button -->
<button onclick="toggleSupportWidget()" style="position: fixed; bottom: 24px; right: 24px; z-index: 2400; width: 56px; height: 56px; border-radius: 50%; background: var(--primary); color: #fff; border: none; box-shadow: 0 10px 25px rgba(79,70,229,0.4); cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; transition: transform 0.3s;" onmouseover="this.style.transform='scale(1.1)'" onmouseout="this.style.transform='scale(1)'">
    <i class="fas fa-headset"></i>
</button>

<script>
function toggleSupportWidget() {
    const w = document.getElementById('supportChatWidget');
    w.style.display = (w.style.display === 'none' || w.style.display === '') ? 'block' : 'none';
}

function sendChatMessage() {
    const input = document.getElementById('chatInput');
    const msg = input.value.trim();
    if (!msg) return;

    const container = document.getElementById('chatMsgContainer');
    
    // User message
    const uDiv = document.createElement('div');
    uDiv.style.cssText = 'background: var(--primary); color: #fff; padding: 10px 14px; border-radius: 12px 12px 0 12px; max-width: 85%; align-self: flex-end; box-shadow: 0 2px 6px rgba(0,0,0,0.05);';
    uDiv.textContent = msg;
    container.appendChild(uDiv);
    input.value = '';
    container.scrollTop = container.scrollHeight;

    // Bot response after 600ms
    setTimeout(() => {
        const bDiv = document.createElement('div');
        bDiv.style.cssText = 'background: #fff; padding: 10px 14px; border-radius: 12px 12px 12px 0; max-width: 85%; box-shadow: 0 2px 6px rgba(0,0,0,0.05);';
        
        const lower = msg.toLowerCase();
        if (lower.includes('order') || lower.includes('track')) {
            bDiv.innerHTML = 'You can check your order status on your <a href="orders.php" style="color:var(--primary);font-weight:bold">Orders page</a>!';
        } else if (lower.includes('return') || lower.includes('refund')) {
            bDiv.textContent = 'We offer a 7-day money-back guarantee. Please fill the support ticket form on this page to request a return.';
        } else {
            bDiv.textContent = 'Thank you for reaching out! A support representative will review your message shortly.';
        }
        
        container.appendChild(bDiv);
        container.scrollTop = container.scrollHeight;
    }, 600);
}
</script>

<?php include '../includes/footer.php'; ?>
