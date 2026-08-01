<?php
$pageTitle = 'FAQ';
require_once 'includes/header.php';

$conn = getDBConnection();
$faqs = $conn->query("SELECT * FROM faqs WHERE status = 'active' ORDER BY order_num");
$conn->close();
?>

<section class="bg-light py-4">
    <div class="container">
        <div class="row">
            <div class="col-md-6">
                <h1 class="h3 mb-0">Frequently Asked Questions</h1>
            </div>
            <div class="col-md-6">
                <nav aria-label="breadcrumb" class="mb-0">
                    <ol class="breadcrumb mb-0 justify-content-md-end">
                        <li class="breadcrumb-item"><a href="<?php echo BASE_URL; ?>">Home</a></li>
                        <li class="breadcrumb-item active">FAQ</li>
                    </ol>
                </nav>
            </div>
        </div>
    </div>
</section>

<section class="section-padding">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="accordion" id="faqAccordion">
                    <?php $index = 0; while ($faq = $faqs->fetch_assoc()): $index++; ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button <?php echo $index > 1 ? 'collapsed' : ''; ?>" 
                                    type="button" data-mdb-collapse-init data-mdb-target="#faq<?php echo $faq['id']; ?>">
                                <?php echo htmlspecialchars($faq['question']); ?>
                            </button>
                        </h2>
                        <div id="faq<?php echo $faq['id']; ?>" class="accordion-collapse collapse <?php echo $index === 1 ? 'show' : ''; ?>" 
                             data-mdb-parent="#faqAccordion">
                            <div class="accordion-body">
                                <?php echo nl2br(htmlspecialchars($faq['answer'])); ?>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                
                <div class="text-center mt-5">
                    <h5>Still have questions?</h5>
                    <p class="text-muted mb-3">Can't find the answer you're looking for?</p>
                    <a href="contact.php" class="btn btn-primary">
                        <i class="fas fa-envelope me-2"></i>Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
