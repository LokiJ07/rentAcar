<?php require_once 'includes/header.php'; ?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-md p-8">
        <h1 class="text-3xl font-bold mb-6">Cancellation Policy</h1>
        
        <div class="space-y-6">
            <div class="border-l-4 border-blue-600 pl-4">
                <h2 class="text-xl font-bold mb-2">Free Cancellation</h2>
                <p class="text-gray-700">You can cancel your booking for free up to 24 hours before the pick-up time.</p>
            </div>
            
            <div class="border-l-4 border-yellow-600 pl-4">
                <h2 class="text-xl font-bold mb-2">Late Cancellation</h2>
                <p class="text-gray-700">Cancellations made within 24 hours of pick-up may incur a fee of 50% of the total booking amount.</p>
            </div>
            
            <div class="border-l-4 border-red-600 pl-4">
                <h2 class="text-xl font-bold mb-2">No-Show Policy</h2>
                <p class="text-gray-700">If you don't show up for your booking, you will be charged the full amount and the booking will be marked as completed.</p>
            </div>
            
            <div class="border-l-4 border-green-600 pl-4">
                <h2 class="text-xl font-bold mb-2">Pending Bookings</h2>
                <p class="text-gray-700">Pending bookings can be cancelled at any time without any charges.</p>
            </div>
            
            <div class="mt-8 p-4 bg-blue-50 rounded-lg">
                <h3 class="font-bold mb-2">Need to Cancel?</h3>
                <p class="text-gray-700 mb-4">Go to <a href="user/my_bookings.php" class="text-blue-600 hover:underline">My Bookings</a> and click the "Cancel" button next to your booking.</p>
                <p class="text-gray-700">If you have any questions, please <a href="contact.php" class="text-blue-600 hover:underline">contact our support team</a>.</p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>