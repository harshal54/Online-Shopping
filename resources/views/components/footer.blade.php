<footer class="mt-16 border-t border-gray-200 bg-white text-gray-600">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-8 md:grid-cols-4">
            <!-- Brand Info -->
            <div>
                <a href="{{ route('home') }}" class="flex items-center text-2xl font-extrabold tracking-tight text-gray-900">
                    <span>Shoe</span><span class="text-primary">Store</span>
                </a>
                <p class="mt-3 text-sm text-gray-500 leading-relaxed">
                    Premium Shoes &amp; Slippers for Every Occasion. Step into comfort, performance, and everyday style.
                </p>
            </div>

            <!-- Categories -->
            <div>
                <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900">Categories</h4>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ url('/products?category=mens-shoes') }}" class="hover:text-primary">Men's Shoes</a></li>
                    <li><a href="{{ url('/products?category=womens-shoes') }}" class="hover:text-primary">Women's Shoes</a></li>
                    <li><a href="{{ url('/products?category=kids-shoes') }}" class="hover:text-primary">Kids Shoes</a></li>
                    <li><a href="{{ url('/products?category=slippers') }}" class="hover:text-primary">Slippers &amp; Sandals</a></li>
                </ul>
            </div>

            <!-- Customer Links -->
            <div>
                <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900">Customer Care</h4>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ url('/account') }}" class="hover:text-primary">My Account</a></li>
                    <li><a href="{{ url('/my-orders') }}" class="hover:text-primary">Track Order</a></li>
                    <li><a href="{{ url('/account/wishlist') }}" class="hover:text-primary">Wishlist</a></li>
                    <li><a href="{{ url('/cart') }}" class="hover:text-primary">Shopping Cart</a></li>
                </ul>
            </div>

            <!-- Contact & Trust -->
            <div>
                <h4 class="text-sm font-bold uppercase tracking-wider text-gray-900">Need Help?</h4>
                <p class="mt-3 text-sm text-gray-500">Email: support@shoestore.example.com</p>
                <p class="mt-1 text-sm text-gray-500">Phone: +91 98765 43210</p>
                <div class="mt-4 flex items-center gap-2 text-xs font-medium text-gray-500">
                    <span class="rounded border border-gray-200 px-2 py-1">VISA</span>
                    <span class="rounded border border-gray-200 px-2 py-1">MasterCard</span>
                    <span class="rounded border border-gray-200 px-2 py-1">UPI</span>
                    <span class="rounded border border-gray-200 px-2 py-1">RuPay</span>
                </div>
            </div>
        </div>

        <div class="mt-8 border-t border-gray-100 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-gray-400">
            <p>&copy; {{ date('Y') }} ShoeStore. All rights reserved.</p>
            <p class="mt-2 sm:mt-0">Free Shipping on orders above ₹499 &bull; 7 Days Easy Return</p>
        </div>
    </div>
</footer>

