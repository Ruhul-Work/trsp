<style>

</style>
<div class="sidebar" id="sidebar">
    <div class="sidebar-inner slimscroll">

        <div id="sidebar-menu" class="sidebar-menu">
            <ul>
                <li class="submenu-open">
                    <h6 class="submenu-hdr">Main</h6>
                    <ul>
                        <li class="submenu">
                            <a href="javascript:void(0);" class="@if (is_active(Route::currentRouteName(), 'dash')) subdrop active @endif">
                                <i data-feather="grid"></i><span>Dashboard</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">
                                @if (can_view(route('dash.home')))
                                    <li>
                                        <a href="{{ route('dash.home') }}"
                                            class="@if (Route::currentRouteName() == 'dash.home') subdrop active @endif">
                                            Admin Dashboard
                                        </a>
                                    </li>
                                @endif
                            </ul>
                        </li>


                    </ul>
                </li>

                <li class="submenu-open">
                    <h6 class="submenu-hdr">Inventory</h6>
                    <ul>
                        @if (can_view(route('tags.index')))
                            <li>
                                <a href="{{ route('tags.index') }}" class="{{ is_active(Route::currentRouteName(), 'tags') ? 'active' : '' }}">
                                    <i data-feather="tag"></i><span>Tags</span>
                                </a>
                            </li>
                        @endif
                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'products')) subdrop active @endif">
                                <i data-feather="box"></i><span>Products</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('products.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'products.index') subdrop active @endif"
                                            href="{{ route('products.index') }}">Product
                                            List</a>
                                    </li>
                                @endif

                                @if (can_view(route('products.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'products.create') subdrop active @endif"
                                            href="{{ route('products.create') }}">Create Product</a>
                                    </li>
                                @endif
                                @if (can_view(route('products.bundle.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'products.bundle.create') subdrop active @endif"
                                            href="{{ route('products.bundle.create') }}">Create Bundle</a>
                                    </li>
                                @endif

                                @if (can_view(route('sales.payments')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'sales.payments') subdrop active @endif"
                                            href="{{ route('sales.payments') }}">Sales Report</a>
                                    </li>
                                @endif

                            </ul>
                        </li>
                        <li class="submenu d-none">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'purchases')) subdrop active @endif">
                                <i data-feather="archive"></i><span>Purchase Product</span><span
                                    class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('purchases.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'purchases.index') subdrop active @endif"
                                            href="{{ route('purchases.index') }}">Purchase
                                            List</a>
                                    </li>
                                @endif

                                @if (can_view(route('purchases.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'purchases.create') subdrop active @endif"
                                            href="{{ route('purchases.create') }}">New Purchase In</a>
                                    </li>
                                @endif


                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'categories')) subdrop active @endif">
                                <i data-feather="layers"></i><span>Category</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('categories.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'categories.index') subdrop active @endif"
                                            href="{{ route('categories.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('categories.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'categories.create') subdrop active @endif"
                                            href="{{ route('categories.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'subcategories')) subdrop active @endif">
                                <i data-feather="git-branch"></i><span>Subcategory</span><span
                                    class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('subcategories.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'subcategories.index') subdrop active @endif"
                                            href="{{ route('subcategories.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('subcategories.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'subcategories.create') subdrop active @endif"
                                            href="{{ route('subcategories.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'childcategories')) subdrop active @endif">
                                <i data-feather="share-2"></i><span>Child Category</span><span
                                    class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('childcategories.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'childcategories.index') subdrop active @endif"
                                            href="{{ route('childcategories.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('childcategories.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'childcategories.create') subdrop active @endif"
                                            href="{{ route('childcategories.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'academic-classes')) subdrop active @endif">
                                <i data-feather="bookmark"></i><span>Classes</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('academic-classes.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'academic-classes.index') subdrop active @endif"
                                            href="{{ route('academic-classes.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('academic-classes.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'academic-classes.create') subdrop active @endif"
                                            href="{{ route('academic-classes.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'editions')) subdrop active @endif">
                                <i data-feather="book-open"></i><span>Editions</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('editions.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'editions.index') subdrop active @endif"
                                            href="{{ route('editions.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('editions.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'editions.create') subdrop active @endif"
                                            href="{{ route('editions.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'edition-linking')) subdrop active @endif">
                                <i data-feather="git-merge"></i><span>Edition Linking</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('edition-linking.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'edition-linking.index') subdrop active @endif"
                                            href="{{ route('edition-linking.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('edition-linking.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'edition-linking.create') subdrop active @endif"
                                            href="{{ route('edition-linking.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'subjects')) subdrop active @endif">
                                <i data-feather="codepen"></i><span>Subjects</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('subjects.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'subjects.index') subdrop active @endif"
                                            href="{{ route('subjects.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('subjects.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'subjects.create') subdrop active @endif"
                                            href="{{ route('subjects.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>



                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'publishers')) subdrop active @endif">
                                <i data-feather="file-text"></i><span>Publishers</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('publishers.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'publishers.index') subdrop active @endif"
                                            href="{{ route('publishers.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('publishers.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'publishers.create') subdrop active @endif"
                                            href="{{ route('publishers.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'authors')) subdrop active @endif">
                                <i data-feather="users"></i><span>Authors</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('authors.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'authors.index') subdrop active @endif"
                                            href="{{ route('authors.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('authors.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'authors.create') subdrop active @endif"
                                            href="{{ route('authors.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>




                        {{-- @if (can_view(route('coupons.index')))
                            <li class="@if (Route::currentRouteName() == 'coupons.index') active @endif">
                                <a href="{{ route('coupons.index') }}"><i
                                        data-feather="bookmark"></i><span>Coupons</span></a>
                            </li>
                        @endif --}}



                    </ul>
                </li>

                <li class="submenu-open">
                    <h6 class="submenu-hdr">Sale Management</h6>
                    <ul>
                        @if (can_view(route('representatives.index')))
                            <li>
                                <a href="{{ route('representatives.index') }}" class="@if (is_active(Route::currentRouteName(), 'representatives')) active @endif">
                                    <i data-feather="users"></i><span>Representatives</span>
                                </a>
                            </li>
                        @endif
                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'orders') || is_active(Route::currentRouteName(), 'spam-orders')) subdrop active @endif">
                                <i data-feather="dollar-sign"></i><span>Sales</span><span class="menu-arrow"></span>
                            </a>

                            <ul class="bintel-menu">


                                @if (can_view(route('orders.pending')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orders.pending') subdrop active @endif"
                                            href="{{ route('orders.pending') }}">Pending Sale</a>
                                    </li>
                                @endif



                                @if (can_view(route('orders.paid')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orders.paid') subdrop active @endif"
                                            href="{{ route('orders.paid') }}">Paid Sale</a>
                                    </li>
                                @endif


                                @if (can_view(route('orders.unpaid')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orders.unpaid') subdrop active @endif"
                                            href="{{ route('orders.unpaid') }}">Unpaid Sale</a>
                                    </li>
                                @endif

                                @if (can_view(route('orders.hold')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orders.hold') subdrop active @endif"
                                            href="{{ route('orders.hold') }}">Hold Sale</a>
                                    </li>
                                @endif

                                @if (can_view(route('orders.pre_order')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orders.pre_order') subdrop active @endif"
                                            href="{{ route('orders.pre_order') }}">Pre-Order</a>
                                    </li>
                                @endif


                                @if (can_view(route('orders.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orders.index') subdrop active @endif"
                                             href="{{ route('orders.index') }}">All Sale</a>
                                    </li>
                                @endif

                                @if (can_view(route('spam-orders.index')))
                                    <li>
                                        <a class="@if (is_active(Route::currentRouteName(), 'spam-orders')) subdrop active @endif"
                                            href="{{ route('spam-orders.index') }}">Spam Orders</a>
                                    </li>
                                @endif


                                @if (can_view(route('reports.couriers')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'reports.couriers') subdrop active @endif"
                                            href="{{ route('reports.couriers') }}">Courier</a>
                                    </li>
                                @endif

                                @if (can_view(route('std.view')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'std.view') subdrop active @endif"
                                            href="{{ route('std.view') }}">Steedfast Auto</a>
                                    </li>
                                @endif






                            </ul>
                        </li>
                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'pos')) subdrop active @endif">
                                <i data-feather="shopping-cart"></i><span>Pos</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('pos.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'pos.index') subdrop active @endif"
                                            href="{{ route('pos.index') }}">Add Sale</a>
                                    </li>
                                @endif
                            </ul>
                        </li>


                        {{-- <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'orderstatuses')) subdrop active @endif">
                                <i data-feather="codepen"></i><span>Order Status</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('orderstatuses.index')))
                                    <li>
                                        <a  class="@if (Route::currentRouteName() == 'orderstatuses.index') subdrop active @endif" href="{{ route('orderstatuses.index') }}"><i data-feather="box"></i>List</a>
                                    </li>
                                @endif

                                @if (can_view(route('orderstatuses.create')))
                                    <li >
                                        <a class="@if (Route::currentRouteName() == 'orderstatuses.create') subdrop active @endif" href="{{ route('orderstatuses.create') }}"><i
                                                data-feather="plus-square"></i>Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li> --}}

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'couriers')) subdrop active @endif">
                                <i data-feather="truck"></i><span>Courier</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">
                                @if (can_view(route('couriers.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'couriers.create') subdrop active @endif"
                                            href="{{ route('couriers.create') }}">Create</a>
                                    </li>
                                @endif


                                @if (can_view(route('couriers.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'couriers.index') subdrop active @endif"
                                            href="{{ route('couriers.index') }}">List</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'paymentmethod')) subdrop active @endif">
                                <i data-feather="credit-card"></i><span>Payment Method</span><span
                                    class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">
                                @if (can_view(route('paymentmethod.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'paymentmethod.create') subdrop active @endif"
                                            href="{{ route('paymentmethod.create') }}">Create</a>
                                    </li>
                                @endif


                                @if (can_view(route('paymentmethod.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'paymentmethod.index') subdrop active @endif"
                                            href="{{ route('paymentmethod.index') }}">List</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                    </ul>
                </li>


                <li class="submenu-open">
                    <h6 class="submenu-hdr">Offer Management</h6>
                    <ul>
                        <li class="submenu d-none">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'campaigns')) subdrop active @endif">
                                <i data-feather="gift"></i><span>Campaign</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('campaigns.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'campaigns.index') subdrop active @endif"
                                            href="{{ route('campaigns.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('campaigns.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'campaigns.create') subdrop active @endif"
                                            href="{{ route('campaigns.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'offers')) subdrop active @endif">
                                <i data-feather="percent"></i><span>Offers</span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">
                                @if (can_view(route('offers.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'offers.index') subdrop active @endif"
                                            href="{{ route('offers.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('offers.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'offers.create') subdrop active @endif"
                                            href="{{ route('offers.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'coupons')) subdrop active @endif">
                                <i data-feather="tag"></i><span>Coupons </span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('coupons.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'coupons.index') subdrop active @endif"
                                            href="{{ route('coupons.index') }}">List</a>
                                    </li>
                                @endif

                                @if (can_view(route('coupons.create')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'coupons.create') subdrop active @endif"
                                            href="{{ route('coupons.create') }}">Create</a>
                                    </li>
                                @endif
                            </ul>
                        </li>

                    </ul>
                </li>

                <li class="submenu-open">
                    <h6 class="submenu-hdr">Section Management</h6>
                    <ul>
                        @if (can_view(route('sliders.index')))
                            <li class="@if (Route::currentRouteName() == 'sliders.index') active @endif">
                                <a href="{{ route('sliders.index') }}"><i
                                        data-feather="monitor"></i><span>Slider</span></a>
                            </li>
                        @endif
                        @if (can_view(route('sliders.sub-index')))
                            <li class="@if (Route::currentRouteName() == 'sliders.sub-index') active @endif">
                                <a href="{{ route('sliders.sub-index') }}"><i data-feather="monitor"></i><span>Sub
                                        Slider</span></a>
                            </li>
                        @endif

                        @if (can_view(route('homecart1.index')))
                            <li class="@if (Route::currentRouteName() == 'homecart1.index') active @endif">
                                <a href="{{ route('homecart1.index') }}"><i data-feather="monitor"></i><span>Home
                                        Banner</span></a>
                            </li>
                        @endif



                        @if (can_view(route('homecart1.index2')))
                            <li class="@if (Route::currentRouteName() == 'homecart1.index2') active @endif">
                                <a href="{{ route('homecart1.index2') }}"><i data-feather="monitor"></i><span>Popup
                                        Banner</span></a>
                            </li>
                        @endif
                        <li class="submenu">
                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'sections')) subdrop active @endif">
                                <i data-feather="book"></i><span>
                                    <Section>Product Section</Section>
                                </span><span class="menu-arrow"></span>
                            </a>
                            <ul class="bintel-menu">

                                @if (can_view(route('sections.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'sections.index') subdrop active @endif"
                                            href="{{ route('sections.index') }}">All Section</a>
                                    </li>
                                @endif


                            </ul>
                        </li>

                        @if (can_view(route('home-category.index')))
                            <li class="@if (Route::currentRouteName() == 'home-category.index') active @endif">
                                <a href="{{ route('home-category.index') }}"><i
                                        data-feather="monitor"></i><span>Static Section</span></a>
                            </li>
                        @endif


                    </ul>
                </li>




                <li class="submenu-open">
                    <h6 class="submenu-hdr">Customer Management</h6>
                    <ul>
                        @if (can_view(route('users.customer.index')))
                            <li class="@if (Route::currentRouteName() == 'users.customer.index') active @endif">
                                <a href="{{ route('users.customer.index') }}"><i
                                        data-feather="user"></i><span>Customers</span></a>
                            </li>
                        @endif
                        @if (can_view(route('users.shop.index')))
                            <li class="@if (Route::currentRouteName() == 'users.shop.index') active @endif">
                                <a href="{{ route('users.shop.index') }}"><i
                                        data-feather="home"></i><span>Stores</span></a>
                            </li>
                        @endif
                    </ul>
                </li>

                <li class="submenu-open">
                    <h6 class="submenu-hdr">Super Admins</h6>
                    <ul class="bintel-menu">
                        @if (can_view(route('user.list')))
                            <li class="@if (Route::currentRouteName() == 'user.list') active @endif">
                                <a href="{{ route('user.list') }}"><i
                                        data-feather="user-check"></i><span>Users</span></a>
                            </li>
                        @endif
                        @if (can_view(route('role.list')))
                            <li class="@if (Route::currentRouteName() == 'role.list') active @endif">
                                <a href="{{ route('role.list') }}"><i
                                        data-feather="shield"></i><span>Roles</span></a>
                            </li>
                        @endif
                        @if (can_view(route('permission.list')))
                            <li class="@if (Route::currentRouteName() == 'permission.list') active @endif">
                                <a href="{{ route('permission.list') }}"><i
                                        data-feather="shield"></i><span>Permissions</span></a>
                            </li>
                        @endif

                        @if (can_view(route('firewall.list')))
                            <li class="@if (Route::currentRouteName() == 'firewall.list') active @endif">
                                <a href="{{ route('firewall.list') }}"><i
                                        data-feather="shield"></i><span>Firewall</span></a>
                            </li>
                        @endif

                    </ul>
                </li>

                {{-- check list --}}

                <li class="submenu-open">
                    <h6 class="submenu-hdr">Settings</h6>
                    <ul>
                        <li class="submenu">

                            <a href="javascript:void(0);"
                                class="@if (is_active(Route::currentRouteName(), 'orderstatuses') || is_active(Route::currentRouteName(), 'paymentmethod')) subdrop active @endif">
                                <i data-feather="settings"></i><span>General
                                    Settings</span><span class="menu-arrow"></span>
                            </a>


                            <ul class="bintel-menu">

                                @if (can_view(route('coupons.index')))
                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'orderstatuses.index') subdrop active @endif"
                                            href="{{ route('orderstatuses.index') }}">Order status</a>
                                    </li>

                                    <li>
                                        <a class="@if (Route::currentRouteName() == 'paymentmethod.index') subdrop active @endif"
                                            href="{{ route('paymentmethod.index') }}">Payment Methods</a>
                                    </li>
                                @endif

                            </ul>
                        </li>



                        @if (can_view(route('settings.website')))
                            <li class="@if (Route::currentRouteName() == 'settings.website') active @endif">
                                <a href="{{ route('settings.website') }}"><i data-feather="globe"></i><span>Website
                                        Settings</span></a>
                            </li>
                        @endif

                    </ul>
                </li>





                {{-- 
                <li class="submenu-open">
                    <h6 class="submenu-hdr">Section</h6>
                    <ul>
                        @if (can_view(route('home-category.index')))
                            <li class="@if (Route::currentRouteName() == 'home-category.index') active @endif">
                                <a href="{{ route('home-category.index') }}"><i
                                        data-feather="monitor"></i><span>Static Section</span></a>
                            </li>
                        @endif

                    </ul>
                </li> --}}


                <li class="submenu-open">
                    <h6 class="submenu-hdr">Reviews</h6>
                    <ul>


                        <!--<li class="@if (Route::currentRouteName() == 'returns.index') active @endif">-->
                        <!--      <a href="{{ route('returns.index') }}"><i-->
                        <!--              data-feather="monitor"></i><span>List</span></a>-->
                        <!--  </li>-->



                        @if (can_view(route('review.index')))
                            <li class="@if (Route::currentRouteName() == 'review.index') active @endif">
                                <a href="{{ route('review.index') }}"><i
                                        data-feather="message-square"></i><span>Reviews</span></a>
                            </li>
                        @endif
                    </ul>
                </li>



                <li class="submenu-open">
                    <h6 class="submenu-hdr">Report Management</h6>
                    <ul>
                        @if (can_view(route('stocks.index')))
                            <li class="@if (Route::currentRouteName() == 'stocks.index') active @endif">
                                <a href="{{ route('stocks.index') }}"><i
                                        data-feather="layers"></i><span>Stock</span></a>
                            </li>
                        @endif



                        @if (can_view(route('sales.report')))
                            <li class="@if (Route::currentRouteName() == 'sales.report') active @endif">
                                <a href="{{ route('sales.report') }}"><i data-feather="dollar-sign"></i><span>Sales
                                        Report</span></a>
                            </li>
                        @endif



                        <!--@if (can_view(route('reports.couriers')))
-->
                        <!--    <li class="@if (Route::currentRouteName() == 'reports.couriers') active @endif">-->
                        <!--        <a href="{{ route('reports.couriers') }}"><i data-feather="truck"></i><span>Courier Report</span></a>-->
                        <!--    </li>-->
                        <!--
@endif-->


                        {{-- @if (can_view(route('wallets.index')))
                            <li class="@if (Route::currentRouteName() == 'wallets.index') active @endif">
                                <a href="{{ route('wallets.index') }}"><i
                                        data-feather="message-square"><span>Wallets</span></a>
                            </li>
                        @endif --}}

                    </ul>
                </li>

                <li class="submenu-open">
                    <h6 class="submenu-hdr">Return Management</h6>
                    <ul>
                        @if (can_view(route('returns.index')))
                            <li class="@if (Route::currentRouteName() == 'returns.index') active @endif">
                                <a href="{{ route('returns.index') }}"><i
                                        data-feather="monitor"></i><span>List</span></a>
                            </li>
                        @endif
                        @if (can_view(route('returns.create')))
                            <li class="@if (Route::currentRouteName() == 'returns.create') active @endif">
                                <a href="{{ route('returns.create') }}"><i
                                        data-feather="monitor"></i><span>Create</span></a>
                            </li>
                        @endif

                    </ul>
                </li>



                <li class="submenu-open">
                    <h6 class="submenu-hdr">Menu Management</h6>
                    <ul>
                        @if (can_view(route('menus.index')))
                            <li class="@if (Route::currentRouteName() == 'menus.index') active @endif">
                                <a href="{{ route('menus.index') }}"><i
                                        data-feather="monitor"></i><span>List</span></a>
                            </li>
                        @endif
                        @if (can_view(route('menus.create')))
                            <li class="@if (Route::currentRouteName() == 'menus.create') active @endif">
                                <a href="{{ route('menus.create') }}"><i
                                        data-feather="monitor"></i><span>Create</span></a>
                            </li>
                        @endif





                    </ul>
                </li>




                <li class="submenu-open">
                    <h6 class="submenu-hdr">Geolocation</h6>
                    <ul>
                        @if (can_view(route('country.index')))
                            <li class="@if (Route::currentRouteName() == 'country.index') active @endif">
                                <a href="{{ route('country.index') }}"><i data-feather="list"></i><span>Country
                                        List</span></a>
                            </li>
                            <li class="@if (Route::currentRouteName() == 'country.city') active @endif">
                                <a href="{{ route('country.city') }}"><i data-feather="list"></i><span>City
                                        List</span></a>
                            </li>
                            <li class="@if (Route::currentRouteName() == 'country.city.upazila') active @endif">
                                <a href="{{ route('country.city.upazila') }}"><i
                                        data-feather="list"></i><span>Upazila List</span></a>
                            </li>
                        @endif


                    </ul>
                </li>
                {{--
     --}}
                {{-- <li class="submenu">
                    <a href="javascript:void(0);" class="@if (is_active(Route::currentRouteName(), 'review')) subdrop active @endif">
                        <i data-feather="archive"></i><span>Reviews</span><span class="menu-arrow"></span>
                    </a>
                    <ul class="bintel-menu">

                        @if (can_view(route('review.index')))
                            <li>
                                <a class="@if (Route::currentRouteName() == 'review.index') subdrop active @endif"
                                    href="{{ route('review.index') }}">List</a>
                            </li>
                        @endif


                    </ul>
                </li> --}}




                {{--  --}}
                <li class="submenu-open">
                    <h6 class="submenu-hdr"><span class="text-danger fw-bold">{{ get_option('panel_name') }}</span>
                        v{{ get_option('panel_version') }}</h6>
                </li>

            </ul>
        </div>
    </div>
</div>
