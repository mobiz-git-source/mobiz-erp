# Mobiz ERP help guide
Written for the in-app assistant (2026-11-17). Each article starts with "## ". The "Keywords" line helps the
assistant find it. Links are page addresses inside the ERP. Keep steps short and use the names shown on screen.
Add or correct articles here; the assistant reads this file as it is (no restart needed after optimize:clear).

## Create a new user
Keywords: user, new user, add user, login, staff account, create user, employee login
1. Open [Users](/user) and click **New**.
2. Fill **Name**, **User Type**, **Role**, **Location**, **Department** and **Designation**. What an app user gets in the mobile app is set on [User Access](/user-access-list) (App programs), not by a role.
3. Enter the **User Name** (used to sign in) and the **Password** twice, then click **Submit**.
4. Give the user the menus they need in [User Access](/user-access-list) (see "Give a user access to menus").
A user only sees the menus ticked for them. A shop admin sees every menu that is switched on for the store.

## Give a user access to menus (permissions)
Keywords: access, permission, menu access, rights, cannot see menu, hide menu, user access, privileges, home page, app access
1. Open [User Access](/user-access-list) (or **Access** next to a user on [Users](/user)).
2. **By user**: pick the user on the left. The list shows each user's web menus (**web: n**) and app programs (**app: n**).
3. **Web menus** tab: tick the screens the user can open (tick a section's box for all of it), choose their **Home** page among the ticked dashboards, and click **Save web menus**.
4. **App programs** tab (app users): see "App access" below.
5. **By menu**: pick one menu and tick every user who may open it, then **Save**.
The new menus work within 5 minutes. A shop admin sees every menu switched on for the store. If a menu is missing for everyone, it is not switched on for the store: ask Mobiz support.

## Roles
Keywords: role, roles, admin role, accounts role, sales role, approval role
1. Open [Roles](/role) and click **New** (or edit a role).
2. Enter the **Role Name** and tick what the role is: Is Admin, Is Accounts, Is Sales, Is Management, Is Production Manager, Is Operations Manager and so on. These decide approvals and some screens (for example only an admin can change rates or back-date).
3. Click **Submit**, then pick the role on the user (Users > Edit).

## Change a user's password / my own password
Keywords: password, reset password, forgot password, change password
- Your own: user menu (top right) > **My profile & password**.
- Another user's (admin): open [Users](/user), use the password action on the user's row, enter it twice and click **Update Password**.
There is no self-service "forgot password": an admin resets it.

## Store settings (company details, logo, TRN, AI assistant)
Keywords: store settings, company details, logo, TRN, VAT number, address, company name, store profile, AI assistant on off
1. Open [Store settings](/profile-update).
2. Update the company name, address, contact and WhatsApp numbers, TRN, VAT %, logo, and **AI assistant** (Yes shows this assistant to all users of the store).
3. Click **Submit**.
Prints and emails use these details.

## Entering dates (date boxes and the calendar)
Keywords: date box, calendar, date picker, date format, enter date, type date
1. Date boxes show dates in the company's date format (for example 27-Nov-2026), set in **Store settings**.
2. To pick a date, click the **calendar icon** on the right of the box (or press **Alt + Down**). The calendar is your browser's usual one.
3. To type a date, click the date and type it any common way, then press **Enter** or **Tab**: `27` (this month), `2711` (27 November this year), `27/11/2026`, `27-11-26`, `27 nov`. **Arrow up / down** moves one day.
4. If what you type is not a date, or is outside the allowed range, the box goes back to the last good date.

## Searching in drop-down lists
- Any drop-down with 12 or more choices (products, customers, accounts, units…) opens with a **search box** when you click it. Type any part of the name, several words in any order, to narrow the list. Use ↑ ↓ and Enter to pick, or Esc to close.
- With the keyboard, tab to the list and press Space or Alt+↓ to open the search. Typing a letter still jumps to the first match, as before.
- On phones and tablets the device's own list is used.

## Store email settings (to email documents)
Keywords: email setup, smtp, send email, email settings, mail server, outlook, gmail
1. Admin: user menu (top right) > **Store email settings**.
2. Enter the From address and name, the mail server (SMTP), port, security, username and password. Common settings are listed on the page.
3. Save, then use **Send test** to check.
After that the **Email** button on prints (for example credit notes) sends from this address.

## Email or WhatsApp a document to a customer
Keywords: share, email invoice, whatsapp invoice, send to customer, send credit note, share link
1. Open the print of the document (for example a credit note > Print).
2. Click **Email**: the customer's email is filled in; edit the message and **Send email**. The email has a "View / print" button.
3. Or click **WhatsApp** and choose WhatsApp app, Copy message (then paste in your open WhatsApp Web) or WhatsApp Web.
The link works for 30 days without signing in; the customer can print it or save it as PDF.

## Sales orders: the order desk
Keywords: sales orders, so, edit so, close so, change sales order, cancel sales order, close sales order, copy sales order, repeat order, open orders, late delivery, sales order status, so list
1. [Sales Orders](/sales-orders) lists every order with where it stands: **Waiting for pick list**, **On a pick list**, **Delivered, to invoice**, **Part invoiced**, **Invoiced**, **Closed**, **Cancelled**. Click a figure at the top or a tab to list those orders; **Late** shows open orders whose delivery date has passed. Search by SO no, customer or PO no, and filter by sales executive. Open orders are listed whatever their date; the dates apply to invoiced, closed and cancelled orders and to "Ordered in the period".
2. **New order** ([New sales order](/sales-orders/new)): pick the customer (their terms, balance due, overdue, open orders, credit limit and last orders show on the right), the sales executive, PO no and date, delivery date and location (filled from the customer's address). Add items with **Add item**, or type a product code in the box above the items and press Enter. The rate is the customer's last rate or the list price, as set in Store settings. **Copy lines** next to a last order adds its lines. A warning shows when the order takes the customer over the credit limit, when they have overdue invoices, or when a line asks for more than the stock. **Save & new** saves and starts the next order. Keys: Enter in Qty goes to Rate, Enter in Rate adds the next line, Ctrl+S saves. **Import order** reads a customer PO as soon as it is dropped or pasted (no Read button): typed text is read when you stop typing. In pasted text write each item as **name, quantity, unit, rate** ("Kunafa chocolate 95g 84 pcs 15.50", "Mixed pickle 1kg 2 ctn rate 45", "qty 50 pcs" also works); a name wrapped onto two lines is joined when the two lines together match a product. The first line (or the line after a blank line) is the customer. Supermarket POs with barcodes and plain item tables without barcodes (Zoho, QuickBooks, Tally: item, qty, rate, amount) are both read, with the PO number, date, customer (by TRN or name), quantities, units and PO prices.
3. Click an order to open it: the items with ordered, delivered, invoiced and pending quantities, its pick lists, delivery notes and invoices, a **History** of everything done to it, and a line saying what comes next with a button to that screen.
4. **Change** an order while it has no delivery note and nothing invoiced (lines already on a pick list move with it). The customer and sales executive stay; items, quantities, rates, VAT, discount, PO, dates, location and notes can change.
5. **Copy** makes a new order with the same customer and lines (handy for repeat orders). **Close** ends an open order: what was not invoiced will not be delivered and it leaves backorders. **Cancel** is only for an order with no pick list, delivery note or invoice yet; otherwise close it.

## Quotations and proformas
Keywords: quotation, quote, sales quotation, proforma, proforma invoice, offer, convert quotation, quotation to order, won quotations, cancel quotation, change quotation
1. [Quotes & proformas](/sales-quotes): switch between **Quotations** and **Proformas**; each list has **Open**, **Ordered** (made into a sales order), **Cancelled** and **All**, for the dates chosen. The figures show the open and ordered value and the won rate.
2. **New quotation** / **New proforma**: customer (terms and balance show on the right), date, currency (quotation) or warehouse (proforma), VAT, notes, then the items; the rate is the customer's last rate or the list price. With VAT, each line gets its product's own VAT rate.
3. On an open one: **Order** (or **Make sales order** under ...) opens a new sales order with its customer and lines; when saved, the quotation shows as **Ordered** with the order number and cannot be ordered again. From a quotation, **Make proforma** makes a proforma with the same lines. From a sales order (the order's **Proforma** button, or **Make proforma** under ... on [Sales orders](/sales-orders)) a new proforma opens with the order's customer and lines. **Change** (a quotation can now be changed too), **Copy as new**, **Print** (with or without logo) and **Cancel** are under ... .

## Sales order dashboard and orders to pick
Keywords: sales order dashboard, open sales orders, pending sales order, pick lists, picklist report, backorders, sales backorders, sales order status, orders to pick, create pick list, order fill rate
1. [Sales order dashboard](/sales-order-dashboard): every open order by stage — **waiting for a pick list**, **on a pick list**, **delivered, to invoice**, **part invoiced** — with the value still to invoice, the age of open orders, orders per day, delivered and invoiced % of the ordered quantity, by salesman, the customers with most open and the oldest open orders. Pick a period (**Today**, **This week**, **This month**, **Last month**, **This year**) or your own dates, and a salesman, at the top. Every card, stage, age band, day, customer and salesman figure opens [Sales orders](/sales-orders) with those orders listed (the customer or age shows as a chip there; click its × to remove it).
2. [Pick lists](/picklists): the pick lists of a period (choose user and dates; search by pick list, customer or SO), with **View**, **Print** and **Cancel**. **New pick list** opens the **To pick** tab of [Deliveries](/deliveries).
3. [Sales backorders](/sales-backorders): order lines delivered in part and not in full: invoiced, or on a delivery note not invoiced yet (e.g. a direct delivery you invoice only when the order is complete). **Pending** = ordered - invoiced - delivered not invoiced - already on a pick list. Tick the lines (on any page) and **Create pick list** for the pending quantity; **Direct delivery** on a line opens the direct delivery of that order (the supplier delivers the rest to the customer; the supplier PO of its last direct delivery is picked for you); **Close SO** closes the whole order. Click an SO number to open the order.
4. **Edit a delivery note before it is invoiced** (date and note): on the sales order page click **Edit** next to the delivery note (its number opens the delivery note itself), or the pencil on [Deliveries](/deliveries), or **Edit date** on [Direct deliveries](/direct-delivery). The date can be any day up to today (also before the order date, when the order was entered later). For a direct delivery the goods receipt, its stock entry and the supplier's delivery note no. move with it. To change quantities: cancel the delivery note on Deliveries › To invoice and make it again; for a direct delivery use **Undo** on the Direct deliveries list (cancelling its delivery note alone is refused, because the goods receipt would stay). The invoice date is set on the invoice screen (today, unless back dates are allowed in the store settings).

## Deliveries: pick, deliver, schedule, invoice
Keywords: deliveries, delivery note, dn, create dn, delivery schedule, reschedule, driver, out for delivery, invoice confirmation, confirm invoice, dn cancel, cancel delivery note, create pick list, orders to pick
[Deliveries](/deliveries) shows the five steps from a confirmed order to its invoice, with how many wait at each; click a step to list them. Search, and filter by sales executive, driver, due today or late. Ticked rows stay ticked when you change page.
1. **To pick**: confirmed orders not on a pick list yet. Tick the orders and **Create pick list** (one pick list for all of them).
2. **To deliver**: pick lists without a delivery note. "picked" means the picking was done in the app. **Create DN** opens the delivery note of that pick list (it reads what was picked); **print** prints the pick list.
3. **To schedule**: delivery notes without a delivery date. Tick them, choose the driver and the date, **Schedule**.
4. **Out for delivery**: scheduled and not delivered yet, late ones in red. Tick and **Reschedule** to change the driver or date.
5. **To invoice**: delivery notes not invoiced yet, with their delivery status. Tick them and **Confirm invoice** (the invoice confirmation, credit checks and approvals are as before).
The cancel button on a delivery note (steps 3 to 5) cancels it: only the quantities of that delivery note go back to the order, and its pick list returns to **To deliver**. An invoiced delivery note cannot be cancelled here (cancel or return the invoice).

## Create a customer
Keywords: customer, new customer, add customer, business partner, client, credit customer, cash customer
1. Open [Customers](/customer) and click **New customer**.
2. Fill **Customer Name**, contact, address, **Bill Type** (Cash, Credit, Bill to bill), **Country**, **Province**, **Receivable GL** and **Sales Executive**.
3. For credit customers enter **Credit Limit** and **Credit Days** and attach the trade licence, VAT certificate and credit application. Whether these three documents are mandatory is a company setting (admin site > company > Setup, key `credit_documents_required`: yes / no); without the key they are mandatory.
4. Save. A new credit customer, or a change of bill type / credit limit / credit days, waits in [Bill type & credit approvals](/customer-credit-approvals) until it is approved.
Many customers at once: **Upload** on the New customer page: download the template, fill one customer per row, choose or drop the file. Nothing is saved if a row has an error; the rows to fix are listed.

## Customer list: filter and Excel
Keywords: customer list, filter customers, salesman customers, sales executive customers, export customers, customer excel
In [Customers](/customer) filter by bill type (chips), customer group, **sales executive** (the customer's own, or the one its route is assigned to; or "No sales executive") and the search box. **Export** downloads the customers exactly as filtered, with route, sales executive, credit terms, groups and accounts.

## Customer groups
Keywords: customer group, group, group statement, which group, add customer to group
1. Open [Customer groups](/customer-group) and click **New group**.
2. Click **Customers** on the group to add customers (several at once) or remove them.
3. The search on the group list finds a group by its name or by a customer in it. The customer list also shows each customer's groups and has a group filter.
Groups are used for group statements (SOA) and group receipts.

## Create a supplier
Keywords: supplier, vendor, new supplier, add supplier
1. Open the Suppliers menu and click **New** ([New Supplier](/supplier/create)).
2. Fill the name, contact, TRN, address, supplier group and payable GL, then save.
If it says there is no supplier group, create one first (Supplier group > Create).

## Create a product / item
Keywords: product, item, new product, add item, stock item, sku, barcode, product type
1. Open Products and click **New** ([New Product](/product/create)).
2. Fill the code, name, **Product Type** (Finished, Raw-Materials, Semi-Finished, By-Product, Consumables, Service, Asset), category, sub category, brand, unit, tax and prices.
3. Save. For many products use the Excel upload with the template on the same page.
The product type must exist in [Product setup](/product-setup), which also holds its inventory and COGS GL accounts.

Edit a product: administrators get the full **Edit**. Other users with the Products menu get **User Edit**, which changes the code, names, product type, the **picture** and the unit barcodes; categories, tax, GL accounts and prices are shown read-only there.

## Product setup (product types and their GL accounts)
Keywords: product setup, product type, inventory GL, COGS GL, product type not listing
1. Open [Product setup](/product-setup) and click **New** (or edit a type).
2. Pick the type, tick what it tracks (inventory, COGS, sellable) and choose its **Inventory GL** and **COGS GL**.
If a product type does not appear on the product form, it is missing here.

## Purchase cycle: purchase order, GRN, purchase invoice
Keywords: purchase, purchase order, PO, GRN, goods receipt, purchase invoice, supplier invoice, buy, confirm purchase
1. **Purchase order**: [New purchase order](/purchase-order/create) - supplier, items, quantities and rates, then save. Print or share it from the list.
2. **Goods received (GRN)**: [Add GRN](/purchase-grn/create) against the PO when the goods arrive.
3. **Supplier invoice**: [New purchase invoice](/warehouse-purchase/create). It is saved as Active (draft).
4. **Confirm** it in [Purchases to confirm](/warehouse-purchase/pending): confirming posts the stock and the accounts.
From a GRN: [GRN Confirm List](/purchase-grn/confirm/list) lists the confirmed GRNs with no purchase invoice yet. Tick the GRN(s) of one supplier and click **Create Purchase**, enter the supplier's invoice no. and date, save, then confirm it in Purchases to confirm.
**Direct delivery**: the GRN against the PO is made for you when you save the direct delivery (into the Direct Delivery warehouse; its narration names the customer and SO). Make the supplier's invoice from that GRN on [GRN Confirm List](/purchase-grn/confirm/list) as above, not a new purchase invoice typed from the PO: that would add the stock a second time.
Returns: [Add Purchase Return](/warehouse-purchase-return/create), then confirm.
Payroll deductions on a purchase (employee fines and the like) follow the line's quantity and rate; click an amount to change it. They can be less than the line (the company bears the rest) but never more: saving or confirming with more is refused. Each deduction shows the line it belongs to (**Line 2**); hovering a deduction lights up its line and the other way round, and the Payroll Deduction button shows how many the line has. On the edit page, **Payroll Deduction** on a line that has deductions lists them: **Change** one (employee, date, amount, narration) or **Add another** (it proposes what is left of the line). Click a narration in the deductions table to change it. Several fines of the same employee and amount are kept as separate deductions. In the lines, the full description shows on hover. (SQL 119 keeps the line of each deduction.)

## Pay a supplier
Keywords: payment, pay supplier, supplier payment, payment voucher, cheque payment, bank payment
1. Open [Payments](/accounts-payment) and click **New** ([New payment](/accounts-payment/create)).
2. Choose the supplier, the payment mode (cash, bank transfer, cheque) and the bank, then tick the bills to pay and the amounts.
3. Save. A cheque payment goes to the PDC list as a post-dated cheque until it is cleared.
4. To print the voucher, open the payment and click **Print**. It shows who was paid, the mode and bank (cheque no and date for a cheque), every bill paid with its supplier reference, the round off and the total paid in figures and words. Cash and cheque vouchers have lines for Prepared / Approved / Received by; a bank transfer shows who entered it instead.
Expense payments without a supplier: [New expense payment](/payment/create). Petty cash: [New petty cash](/petty-cash/create).

## Sales: quotation, sales order, invoice
Keywords: sales, sale, invoice, sales order, quotation, proforma, sell, billing customer, tax invoice
1. Optional quotation: [Quotes & proformas](/sales-quotes) > **New quotation**.
2. Sales order: [New sales order](/sales-orders/new) - customer, items, quantities. All orders and where they stand: [Sales Orders](/sales-orders).
3. The order goes through the sales flow (schedule / confirm / deliver) and becomes the tax invoice. Pending steps are under the Sales menus (for example Sales order pending, Sale to confirm).
4. Other income invoices (services, rent): [New Invoice](/other-invoice/create).
5. Edit an invoice from [Invoice list](/invoice-list) > Edit. **Bill mode** (Cash, Credit, Bill to bill) can always be changed, even on an invoice that is paid or locked: it is only the label on the invoice and does not change amounts, the ledger or the outstanding. The change is kept in the invoice's history.
6. The **customer** of an invoice can be changed on the same Edit page (search by name or code) when the invoice can be fully edited: no receipt allocated, not awaiting approval, invoice editing allowed, and not made from a sales order. On save the outstanding, the ledger and the lines move to the new customer; prices stay as they are. The change is kept in the invoice's history.
Invoices whose cost is above the selling price wait in [Invoice Approvals](/invoice/approvals).

## Export invoice / invoice in another currency (USD)
Keywords: export, export invoice, zero rated, zero-rated, foreign currency, usd, dollar, currency, exchange rate, exporter, importer, incoterms, port of loading, shipping details
1. On the sales order ([New Sales Order](/sales-orders/new)) choose the **Currency** (e.g. USD) and its **Rate** (AED for 1 USD; filled from Currency setup, can be changed). Enter the prices in that currency.
2. On [Sale to confirm](/sale-to-confirm) the currency and rate come from the order. For an export choose **No Vat** and fill **Export & shipping details**: date of supply, mode of transport, port of loading / exit, destination port, Incoterms (shown for a customer outside the UAE, a foreign currency or Invoice Type "Export").
3. The print is the UAE export tax invoice: Supplier (Exporter) / Recipient (Importer), VAT 0% zero-rated export, the totals in USD and the VAT and total in AED with the rate.
The books are in AED: the ledger, customer balance, VAT return and all reports use the AED amounts at the invoice's rate; the USD figures are kept for the print. A foreign-currency invoice cannot be edited: cancel it and invoice again.

## Sales returns
Keywords: sales return, so return, return from customer, credit for return, confirm return, reverse return, cancel return, so return cancel
1. [Sales returns](/sales-returns) lists every return: **Drafts** (saved, not posted; listed whatever their date), **Confirmed** (posted: stock back in, VAT and the customer's credit), **Reversed** and **Cancelled**, for the dates chosen. Click a figure or a tab to list them; search by return number or customer.
2. **New return** opens the return form as before. A draft: **Open & confirm** to check the lines and confirm it, or cancel the draft (nothing was posted).
3. A confirmed return: **Reverse** posts it back on its own date (stock out again, VAT and credit reversed) after the same check as before (a return used in a credit allocation must be undone there first); give the reason. The history button shows the reversal record.

## App access (which programs a user has in the mobile app)
Keywords: app access, mobile app icons, app permissions, app menu, give app access, remove app icon, driver app, salesman app, management dashboard app, invoice approval app
1. Open [User Access](/user-access-list), pick the user and open the **App programs** tab (only for users of type App or Both). There is no app role: the app shows exactly the ticked programs. **app: none** means no programs (the user cannot log in to the app).
2. The company's programs are listed by where the app shows them: **Home screen**, **Customer page** (on a customer's page), **Management** (management dashboard, invoice approval). Where each program shows is set once in Mobiz admin, not per user. Production, store and driver programs are on the home screen too.
3. **Salesman dashboard** is a program: the sales figures at the top of the home screen (today's sales, cash in hand, visits, orders, invoices, collections), which need a van. Give it to salesmen; without it the home screen shows only the programs and never asks for a van. "Van not allocated" is shown only when a van program (Van stock, Customers, Products) is opened by a user without a van.
4. **Management dashboard**: given, the app opens on it (with **My programs** in its side menu for the home screen); the home screen's side menu has **Management dashboard** for users who have both.
5. Click **Save app programs**. The user gets it the next time the app starts or after logging in again. **Copy from** gives them the same list as another user. To take all app programs away, untick everything and save: the user cannot log in to the app, and a phone already signed in is logged out within a minute.
6. Programs set to No for the company (Mobiz admin icon settings) are not listed and nobody gets them. Invoices someone is asked to approve always reach them.

## Management dashboard in the mobile app
Keywords: management app, manager dashboard, app dashboard, pdc app, cheques app, today sale app, collection app
1. Give the user the **Management dashboard** program in [User Access](/user-access-list) (App programs tab).
2. The app shows the same figures as the web [Dashboard](/dashboard) for the period picked at the top (Today, Week, Month, Year or dates): net sales, collection, receivables, cheques in hand, sales orders, what needs attention, salesmen, receivables by age and top customers.
3. Tap **PDC** for pending cheques by due date (overdue, today, next 7 days, later), received or issued, with search. Clearing or bouncing a cheque is still done on the web [PDC page](/pdc).
4. **Needs attention** lists only what has items. Tap a line to see them: draft invoices and purchases from earlier days, expired documents and documents expiring soon.
5. **Credit approvals** (from the attention list or the side menu): new credit customers and changes of bill type, credit limit or credit days waiting for approval. **Approve** applies the change; **Reject** needs a reason. It is the same list as the web [Bill type & credit approvals](/customer-credit-approvals): whichever is used first counts.
6. Net profit is not shown on the dashboard (web or app), because it depends on entries such as depreciation, accruals and stock valuation that are often not posted yet. Use the [P&L report](/pl-report).

## Labour qty per person (pitted qty, reward)
Keywords: pitted qty, pitting, qty per person, night shift ranking, day shift ranking, labour qty report, best worker, reward, top performer, kg per employee, labour ranking
1. Open [Qty per person](/work-center-labor-allocations/qty-report): menu **Labour Qty Ranking** (SQL 118), or the button on [Work center labour allocation](/work-center-labor-allocations).
1. **Ranking**: **Overall** (all shifts together), **Day shift** (day and full-day shifts) or **Night shift**, each ranked on its own. A shift is day or night by its type in the shift master (by its name when it has no type).
2. Pick **This month**, **Last month**, **This week**, **Last week** or **Dates**, and if needed a work center (e.g. the pitting one) and a shift.
3. The top 3 are shown first, then the ranking: qty (KG), share of the total, days worked, average per day and best day. Equal totals share a rank. Click a person to see each day (shift, work center, qty) with a link to the allocation.
4. **Excel** downloads the ranking and the per-day lines. The qty comes from the labour allocations (qty per person present, asked on work centers set to "qty per person"); people marked absent are not counted.

## Production entry and labour allocation in the mobile app
Keywords: production app, production entry app, enter production phone, labour allocation app, labor allocation mobile, who worked app, tablet production
1. Give the user the **Production entry** and/or **Labour allocation** programs in [User Access](/user-access-list) (App programs tab). The user needs a production location (as on the web).
2. **Production entry** opens on the current shift (date and batch no.) with the open production orders of the user's location and the items to make (the order's product and its semi-finished parts, as on the web [Production](/production-detail/list) list). Tap **Enter**, type the good quantity (and damaged quantity if any): the components' standard quantities follow as you type; the actual quantities are optional, as on the web. **Save** or **Save & enter another**. The entry shows at once under **This shift**.
3. The app saves through the same checks as the web: the BOM of the shift's production area, packing units for packing work centers, a damage warehouse for damaged quantity, ingredients for packing labels, no duplicate within 5 minutes. When something is refused the app shows the reason on the form. Late productions (closed shifts), label dates and component batches are still entered on the web.
4. **Labour allocation** shows a day (arrows or tap the date): **Needs labour** lists the work centers and shifts that produced but have no people yet; **Allocated** lists the saved ones. Tap one (or **New allocation**), tick who was present (**All** / **None**, search by name) and save. For a new allocation yesterday's people are ticked as a suggestion; people already present elsewhere that day are marked. Where the work center needs it, enter each person's qty (KG). It is the same allocation as the web [Work center labour allocation](/work-center-labor-allocations): one per date + shift + work center; the app keeps the machines, supervisor and remarks set on the web.
5. On tablets the lists stay centred, and production entry shows the orders and this shift side by side in landscape.

## Mobile app: "No network" bar and the invoice list's bill mode
Keywords: no network, app offline, back online, not saved, app buffering, app loading forever, bill mode app, cash credit filter app
- When the phone cannot reach the server the app shows a red **No network** bar with a countdown and **Try now**, and keeps trying on its own; screens that were loading fill in as soon as it is back, and the bar turns green (**Back online**) for 2 seconds. A save that could not reach the server is never sent again on its own: the bar says **Not saved**, and the user should check the list before saving again.
- The app's **Sales Invoice** list shows each invoice's bill mode (Cash green, Credit purple, Bill to bill amber) and can be filtered by it.
- The app's lists (Sales invoices, Returns, Orders, Receipts) have a search box, pull down to refresh, and show **Try again** when they cannot load. A save the server refuses shows its reason in a red bar on any page. PDFs from the app (invoice, return, order, quotation, receipt, day close, PDC) use the web report layout: company on the left, logo on the right, blue title line.

## App problem log (why a phone shows "no products" or "could not load")
Keywords: app log, app errors, mobile errors, no products found, could not load, network issue, app not loading, slow app, app problem
[App problem log](/app-logs) lists what went wrong for each phone user: no network or timeout on the phone, a request sent without the store / van / user, sign-in problems (expired or refused session), server errors, slow replies and an old app version. Pick the days, a user or a type, or search. The summary cards show how often each happened, and **By user** shows who is affected most. Phones send their entries in the background with the next build of the app; server-side entries start at once. "Network" and "timeout" mean the phone could not reach the server; "missing store / van / user" means the app lost the user's settings and the user should sign out and in again.

## POS sale
Keywords: pos, point of sale, counter, cash sale, shop sale, open counter, close counter
1. Open the counter: [New counter](/pos/counter/new).
2. Sell from [New POS Sale](/pos-sales/create).
3. At the end of the shift close the counter: [Close counter](/pos/counter/close).
Card sales go to the Card Clearing account until the card settlement is recorded in [Card Reconciliation](/card-reconciliation).

## Receive money from a customer (receipt)
Keywords: receipt, collection, receive payment, customer payment, collect money, cheque received, advance
1. Open [Receipts](/group-cheque-collection) and click **New receipt** ([New receipt](/payment-collection-new)).
2. Choose the customer (or a customer group), the mode (cash, bank, card, cheque) and the amount.
3. Tick the invoices it pays, or leave it as an advance, then save.
   - **Advance Amount**: the whole receipt is an advance (no invoices are paid by it now).
   - **Excess Amount**: the customer pays more than the total outstanding. Collect every invoice in full; what is left is kept as an advance line (narration Advance). It is refused while any invoice is still open.
A cheque receipt goes to the PDC list until it is cleared. Advances, excess kept as advance (from here or from the mobile app) and credit notes are set against invoices in [Allocate advances & credits](/advance-receipt-allocation), or picked as a credit line on the next receipt here or in the app. Whatever uses them, the remaining balance is the same everywhere. A receipt whose advance has been used cannot be cancelled until that use is cancelled or undone. With a receipt selected there, credit lines (CR: sales returns, credit notes, opening credit balances) can be allocated together with invoices (DR): the credits settle the invoices chosen with them and the receipt pays the rest (receipt 2000 + return 500 settle an invoice of 2500; the credits are saved as a credit allocation CA voucher). Credits chosen cannot be more than the invoices chosen. Opening credit balances can also be picked under Credits on their own.
**Foreign-currency (USD) invoice paid in full at a different rate:** enter the AED actually received and tick **Paid in full - close exchange difference** on that invoice. The receipt posts the exchange loss (received less) or gain (received more) itself, under the same receipt number, up to 5% of the invoice. Without the tick, a payment within 5% of the balance is refused (so a few AED are not left open); a real part payment (more than 5% short) is allowed. The exchange gain / loss account must be marked once (ask your accountant / Mobiz support).

## Customer pays more than the invoices in the mobile app (advance)
Keywords: advance, excess payment, overpayment, pays more, extra amount, customer credit, app collection, payment collection app
1. In the app's Payment Collection, when **You are Paying** is more than the customer's **Total Outstanding**, allocate every invoice in full, switch on **Keep … as advance** and save. Only what is left after all invoices are paid can be kept as advance; while any invoice is still open, the money goes to the invoices. Round off is not used with an advance.
2. The receipt settles the selected invoices and keeps the rest on the customer as an advance (a credit line with the same receipt number, narration Advance). It shows in the customer's outstanding and statement.
3. On a later collection the advance comes in the list like a return: allocate it against the new invoices. It can also be used on the web: as a credit line on a new receipt, or under Credits in [Allocate advances & credits](/advance-receipt-allocation).
4. A receipt whose advance has already been used cannot be cancelled until the receipt that used it is cancelled.

## Cancelled receipt: which invoices it had settled
Keywords: cancelled receipt, receipt cancel, reversed receipt, cheque returned, allocation, which invoices, receipt view
When a receipt is cancelled (for example a cheque returned to the customer and a new receipt made), the cancel releases the invoices it had settled. To see what it had settled, open it from [Receipts](/group-cheque-collection) (**View** is shown for cancelled receipts too). The page says it is cancelled, with the reversal number, date, who cancelled it and the reason, and lists the invoices and amounts it had settled before the cancel. Those invoices are open again, or settled by the new receipt.

## Post-dated cheques (PDC): clear, bounce, change date
Keywords: pdc, post dated cheque, cheque clear, bounce, return cheque, cheque date, change cheque date, deposit cheque
1. Open the [PDC list](/pdc/list). Search by document no, cheque no, clear no or party.
2. **Clear** when the bank credits it (the cleared date cannot be before the cheque date).
3. If the party changed the cheque date, click **Date** first, enter the new date and the reason. The receipt / payment voucher gets the new date too and the old one stays in the cheque's history.
4. **Bounce** or **Return** when the cheque comes back; redeposit later with Clear.
The [PDC Dashboard](/pdc/) shows what is due.
Cheques of a cancelled receipt or payment are not listed (the cancel takes an uncleared cheque off the PDC list); to replace a returned cheque, cancel its receipt and make a new receipt.

## Credit note / debit note
Keywords: credit note, debit note, return, discount after invoice, cn, dn, supplier credit note
1. Customer credit note: [New customer credit note](/credit-note-customer/create). Supplier: [New supplier credit note](/credit-note-supplier/create). Debit notes are under the same menus.
2. Choose the party, the account, amount and VAT. It is saved as a draft.
3. Confirm it to post. An open credit is set against invoices with **Allocate**.
4. Print it; from the print you can Email or WhatsApp it.

## Statement of account (SOA)
Keywords: soa, statement, statement of account, customer statement, ledger, outstanding, group statement
1. Open [Statement of accounts](/soa-report).
2. Choose a customer or a customer group, the period and **Outstanding** or **All**, then show it.
3. Print it, save it as a **PDF** (works on phones too; long statements are split into A4 pages with the headings repeated) or export to Excel (the group Excel is one sheet, ready to send to the customer).
4. **Email** or **WhatsApp** sends the customer a link to the statement as it is now (the link works for 30 days). WhatsApp: the app, WhatsApp Web, or copy the message.
5. A customer statement also shows: **credit period**, **credit limit**, **credit limit utilized** (and % of the limit), **credit limit balance**, **average payment days** (days from invoice to receipt, weighted by amount, over the receipts of the last 12 months), **Due on** and **Overdue days** for each open invoice (due = invoice date + the customer's credit days, counted to the To date), the **ageing** (Not due, 1-30, 31-60, 61-90, 91-120, 121+ days overdue, amount and %), and **Total outstanding – post-dated cheques received but not cleared = Final balance due**.
Supplier statements: [SOA supplier](/soa-report-supplier).

## Contra statement (supplier and customer)
Keywords: contra statement, contra soa, combined statement, supplier customer statement, party offset statement, net balance, set off
1. Open [Contra statement](/soa-contra) (also from [Party offsets](/party-offset): **Contra statement** at the top, or **Statement** on a confirmed offset).
2. Choose the customer ⇄ supplier (the pairs linked for party offsets), the period and **All transactions** or **Outstanding**, then **Show statement** (or **Excel**).
3. Both ledgers are in one list by date, each line marked **Customer**, **Supplier** or **Contra**, with one running balance: positive = the party owes us, negative = we owe them. The cards show the customer receivable, the supplier payable, the offsets of the period and the net closing.
4. A party offset is one **Contra** line (the same amount as debit and credit), so it does not change the net balance. Print, PDF or Excel as with the other statements.

## Ageing (who owes what, how old)
Keywords: ageing, aging, overdue, outstanding by days, receivables, payables, send ageing, share ageing, whatsapp ageing, email ageing
- Customers: [Customer ageing](/aging-report) and [Ageing summary](/customer-outstanding).
- Suppliers: [Supplier ageing](/aging-report-supplier). Employees: [Employee ageing](/aging-report-employee).
- **Age buckets:** each company has its own buckets, the same in customer, supplier and employee ageing, the Ageing summary, the one-customer page and the ageing strip on invoice approval. The default is 0-30, 31-60, 61-90, 91-120, 120+. To change them, ask Mobiz support (System setup key `aging_buckets`, the cut-off days, e.g. `15,30,60,90,180`).
- **Excel (Invoices view):** the first sheet, *By customer*, is laid out like the PDF: each customer's heading (salesman, credit), their invoices, and a total, with a grand total at the end. Use the [1] [2] buttons on the left of Excel to fold it to customer totals only. The *Invoice list* sheet has one row per invoice for filtering or pivots, and *Summary by customer* has one row per customer.
- **Due and overdue:** [Customer ageing](/aging-report) shows **Due** (still within the customer's credit days) and **Overdue** (past them) beside the balance, as cards and columns, for each customer, province and the grand total. A customer with no credit days is overdue from the day after the invoice. Click the **Due** or **Overdue** card to list only those customers (in the Invoices view, only those invoices); hover over the days of an invoice to see its due date. Excel and PDF include both columns.
- **Send one customer their ageing:** in [Customer ageing](/aging-report) click the share icon beside the customer's name. Their open invoices (days, amount, paid, open) and the age buckets open as an A4 page with Print, PDF, **Email** and **WhatsApp** (app, WhatsApp Web, or copy the message). The customer gets a link to the page as it is now (30 days).

## Journal entry
Keywords: journal, journal entry, jv, manual entry, adjustment entry, gl entry
1. Open [New journal entry](/journal-entry-create).
2. Add the lines: account, debit or credit, narration. Debits must equal credits.
3. Save: it posts to the GL at once. List: [Journal entries](/journal-entry-index).

## Chart of accounts (COA)
Keywords: chart of accounts, coa, account head, gl account, new account, ledger account, group account
1. Open [Chart of accounts](/account-heads) and click **New**.
2. Enter code, name, type (Asset, Liability, Equity, Revenue, Expense) and **Classification**: Group (holds other accounts) or Normal (you post to it). A Normal account belongs to a group and takes its type.
3. Special roles are tick-boxes on the account's edit page: Bank, PDC receivable / payable, Card clearing, Rebate, Bank charges, Cost of goods purchase, Round off, Sales / purchase discount, advances, salary advance clearing, inventory write-off, customer / supplier group. Most can be on one account per store.
If a screen says "Missing GL Link: X", tick X on the right account.

## Banks and cash accounts
Keywords: bank, add bank, cash account, bank master, default bank, default cash
1. Open [Banks](/bank-master-index) and click **New** ([New bank](/bank-master-create)).
2. Choose the type (BANK or CASH), the GL account, account details, and **Default** (Yes) for the main bank and the main cash.
Receipts, payments, payroll and PDC take the default cash / bank from here.

## Bank reconciliation
Keywords: bank reconciliation, bank statement, reconcile, match bank
1. Open [Bank reconciliation](/bank-reconciliation/) and click **New**.
2. Upload the bank statement, match the lines to the system entries, then complete it.
Report: [Bank Reconciliation Report](/reconciliation/report).

## VAT return
Keywords: vat, vat return, tax return, fta, vat summary, input vat, output vat, vat summary excel, vat summary pdf, vat approval
1. Open [UAE VAT Summary](/vat/summary) and choose the period.
2. Check the sales and purchase details ([sales details](/vat/sales-details), [purchase details](/vat/purchase-details)).
3. Use the figures for the FTA return; [VAT returns](/vat-returns) keeps the filed periods.
4. In a return, click the documents link on a line (sales, purchases, returns) to list its documents with date, number, reference, party, TRN, narration, taxable, VAT and total. Search covers the narration too, and **Excel (CSV)** includes it. Click a document to see its items.
5. Before filing, send the return to the admin for approval: in the return click **Summary Excel** or **Summary PDF**. Both have the return figures, the count and totals of each line, and every document behind each line (Excel: one sheet per line). The PDF has Prepared by / Approved by lines for signing. If documents changed after the figures were saved, the report says so: press **Recalculate** first.
6. **Export to Excel / PDF** on the [UAE VAT Summary](/vat/summary) page gives the same report for the chosen dates, without a return.
7. **Paying the VAT**: in a filed return, **Record payment** takes the VAT amount, any **penalty** and the **service charge** the authority adds when you pay by card. **Payment to the tax authority** shows the total (VAT + penalty + service charge), which is the one amount taken from the bank. The entry is Dr VAT payable, Dr penalty expense, Dr card service charge expense, Cr bank. Choose the **Card service charge expense** account once in the VAT settings. The payments list shows each part and the total paid.

## Financial reports
Keywords: profit and loss, p&l, balance sheet, trial balance, cash flow, reports, day book, ledger report, comparison, weekly, monthly, quarterly, half yearly, yearly, graph, trend
- Profit & loss: [P&L report](/pl-report) (layouts in [P&L builder](/pl-builder)); month comparison [here](/pl-report/compare).
- [Balance sheet](/balance-sheet), [Cash flow statement](/cash-flow-statement) (worked out automatically from cash and bank movements), [Fund flow statement](/fund-flow-statement) (working capital), [Ledger](/ledger), [Day book](/day-book-statement).
- **Period comparison** ([Ledger](/ledger), [Cash flow statement](/cash-flow-statement), [Profit & loss](/profit-loss), [Sales summary](/sales-summary), [Purchase summary](/purchase-summary), [Expense report](/expense-report), [Customer ledger](/ledger-report-customer), [Supplier ledger](/ledger-report-supplier)): choose **Weekly, Monthly, Quarterly, Half-yearly or Yearly** to split the selected date range. You get a graph and a table with each period's figures, the change against the previous period (amount and %), and the highest and lowest periods. Quarters, halves and years follow your financial year start. A period marked **part** is cut by the date range, so it is not a full week / month. Click a period (bar or row) to open just that period. **Excel** downloads the table. The page remembers the split you chose.

## Group company and fund transfers
Keywords: group, group company, fund transfer, inter-company, intercompany, fund allocation, re-allocation, group bank, due from, due to
A group is a company of its own (its own login, users and books) that sees its member companies. Mobiz creates it and links the members (admin site › Stores › Group); the menus Group › … are ticked for it in admin › Menu (a group's Menu page shows only the Group section; **Show the other sections** for the rest). New menus ticked there work at once.
1. **Group setup** (group login): for each company, choose or create its inter-company account with every other company, and its bank charges account. Save.
2. **New fund transfer**: date, type (Allocation: group bank → company · Return: company → group bank · Re-allocation: company → company), the two banks, the amount and rates (1 for AED banks), purpose. Save for approval.
3. **Approve**: another group user with Group › Approve fund transfers opens it and presses **Approve and post**. Both companies get their entries at once: sender Dr inter-company / Cr bank; receiver Dr bank / Cr inter-company. The person who entered it cannot approve it; they can withdraw it while it waits.
4. A posted transfer can be **cancelled** (approvers): reversing entries in both companies on the cancel date, with the reason.
5. [Inter-company balances](/group/balances) shows who owes whom at a date; the two companies' books should always add up to zero. The [group dashboard](/group) shows every bank of the group and its companies and the funds out with each company.
Fund transfers do not touch invoices, outstanding lists or ageing; they are not purchase settlements.

## Inter-company invoices become purchases (with approval)
Keywords: inter-company invoice, intercompany purchase, group company invoice, invoice to sister company, approve inter-company, purchase from group company
1. Once, in the group login: Consolidated reports › Inter-company trade › **Who is who**: for each company choose the customer and supplier that stand for the other company, and in the last column the date from which its invoices go across. Save.
2. The selling company invoices as usual (to that customer). Once the invoice is confirmed it waits in the buying company under [Inter-company invoices](/ic-invoices) › **To approve**.
3. In the buying company an approver (menu "Approve inter-company invoices", or the company admin) opens it, checks each of the seller's products against **your product** and **your unit** (matched by earlier approvals, barcode, code or name; choose where empty) and clicks **Approve**. A purchase is created, pending, from the supplier that stands for the seller, dated as the invoice, with its number as reference.
4. Confirm that purchase in the usual purchase confirmation (warehouse, stock, posting) — the link is on the invoice.
Or **Reject** with a reason (the seller then corrects it with a credit note). A rejected invoice can be looked at again. Nothing is posted in the selling company from here.

## Group consolidated reports
Keywords: consolidated, consolidation, group p&l, group profit and loss, group balance sheet, group trial balance, group cash flow, fund flow, chart mapping, eliminations
In the group login: Group › [Consolidated reports](/group/reports/pl). Each report has a column per company (the group company first), and the group total; **Excel** downloads it; click a section to fold it.
1. **Profit & loss** (from – to) and **Balance sheet** (as of a date): each company's accounts sit in the same sections as in its own statements. Profit up to the date is shown in equity.
2. **Trial balance** (as of a date): net balance per line and company, with group debit and credit.
3. **Cash flow** (from – to): operating, investing and financing per company, worked out as in each company's own cash flow; fund transfers appear as Inter-company funding.
4. **Fund flow**: bank balances of every company at the start and end; what the group allocated, got back and re-allocated (posted fund transfers) and what each member owes the group; and the sources and uses of funds per company.
5. **Chart mapping**: the companies keep their own charts. Accounts with the same name are added together; to add up accounts with different names (e.g. "Salaries" and "Staff salaries"), give them the same group line and save. Leave it empty to use the account's own name.
6. **Inter-company trade**: once, in **Who is who**, choose in each company's books the customer and the supplier that are the other company (suggested by name; check and save). The page then shows, per seller → buyer, what the seller sold and the buyer bought (before VAT, less returns) and what each shows as owed, with the differences to check.
Eliminations column: the inter-company accounts used by fund transfers; sales between the companies (out of revenue and, by the same amount, out of cost of sales); what they owe each other for goods and services (out of receivables and payables; if the two sides differ, the difference shows in equity as "to check"). The trial balance takes out only the fund-transfer accounts. If the balance sheet says it is out of balance, look in the trial balance for **Not classified** accounts or at Inter-company balances.
Menus: Mobiz ticks Group › Consolidated … in admin › Menu for the group company; then give users access in User Access.

## Countries and emirates / provinces
Keywords: country, emirate, province, add emirate, add province, region, state, countries list, emirates list
1. Open [Countries & emirates](/country). Each country shows its emirates / provinces; click a country to open them.
2. **Add** a new emirate / province at the bottom of its country; change a name and **Save**; untick **active** to stop offering it on new customers and suppliers (existing ones keep it). One that is not used can be deleted.
3. **New country** and the pencil edit the country itself (ISO code, phone digits, default, document requirements).
Each company has its own lists: the same name twice is refused (spaces and case ignored).

## Sales and purchase summary
Keywords: sales summary, purchase summary, route wise sales, emirates wise sales, region wise sales, province wise sales, product wise sales, customer wise sales, supplier wise purchase, category sales, sales by month, sales comparison
1. Open [Sales summary](/sales-summary) or [Purchase summary](/purchase-summary) (the button at the top switches between them).
2. Choose the dates and **Show**: by product (one row per product and unit), by customer / supplier, by sales executive, by route (when your company works with routes), by emirate / province (the old Region / Emirates wise sales report), by category, or document lines. **More filters**: salesman, route, emirate / province, customer group, product type, category, sub-category. In **By route** (or by sales executive), click a row to see its customers. **Columns: Routes** puts a column per route instead of per period: with **Show: By product** that is each product sold on each route (Excel too). Van returns from the app are deducted with the other returns.
3. The tiles give the total (with VAT), the number of invoices and the average, customers / suppliers and products.
4. **Period comparison** splits the dates weekly, monthly, quarterly, half-yearly or yearly, with a graph and the change from the previous period. The same split gives the period columns of the table below (untick **Period columns** for totals only).
5. In the table choose **Amount, Taxable, VAT or Quantity**, or **All** for quantity, taxable, VAT and amount side by side (for each period and the total; untick **Period columns** for one line per row with the four figures). Search, and click a column title to sort (with All it sorts by amount). **Share** is each row's part of the total.
6. **Excel** downloads the table and a sheet per period; **Print** prints the page.
Figures are confirmed documents after the invoice discount. In the sales summary confirmed sales returns are **deducted** (net sales, as in the van sale report), in the same row and period as their product / customer / route; **Sales returns: Not deducted** shows invoices only. The first tile shows invoices − returns, and Document lines lists the returns in red.

## Stock adjustment and stock take
Keywords: stock adjustment, stock take, physical count, add stock, remove stock, damaged, expiry, write off
1. Adjustment: [New warehouse stock adjustment](/warehouse-stock-adjustment/create). A positive quantity adds stock, a negative one removes it.
2. Stock take: [Warehouse stock take](/warehouse-stock-tacke) - create it, count (scan labels with the app), then complete it to post the differences.
Stock reports: [Current stock](/current-stock-report), [Stock movement](/stock-movement-report).

## Productivity report and labour productivity summary
- [Productivity report](/reports/productivity) shows labour present, labour hours and cost against output in KG. **Show** picks the layout: *Day by day* (each date, work center and shift), *Per work center*, or **Summary by period**.
- **Summary by period** is the labour productivity summary. The rows are *Avg no. of labour / batch, Labour hours, Labour cost, Labour hour rate, Output (KG)* and *Labour cost / KG*. The columns are the **average** over the date range, then each day, week, month or year (choose under **Columns**), each followed by its **% to avg**.
- Pick one work center, or all of them together. Leave Shift on *All shifts* to include every shift, and every batch is counted.
- In the average column, hours, cost and output are averaged over the periods that had work; the rates are worked out from the whole range's totals.
- Green % means better than average: fewer labour per batch, a lower hour rate or cost per KG, or more output. Red means worse.
- Daily columns are limited to 62 days. **Excel** and **Print** give the same layout.

## Material request (raw materials for production orders)
Keywords: material request, transfer request, product transfer request, raw material request, request materials, issue materials to production, production order materials, combine orders
1. Open [Materials by production order](/material-request/orders): every open production order with how much of its raw materials is requested and issued. Tick one or more orders and click **Request materials of selected orders** (or **Request pending** on one order). You can also start from [Material Requests](/material-request/list) › **New** and choose the orders there.
2. Orders that are closed, or whose **produced quantity has reached the order quantity**, are treated as closed and are not listed.
3. One request goes to one production location: orders of another location are greyed out once you pick one. The **To** location is filled in; choose the **Work center** and the **Shift**. There is no **From** store on the request: the store chooses where it transfers from (step 7). The stock shown is what all the store locations have.
4. The table lists the raw materials of **every production step** of the selected orders (their BOMs and the BOMs of their semi-finished items), **one line per material**: the same item for several orders is requested once. Click **for 2 orders / 3 steps** under a material to see the split. When saved, the quantity is split over the orders, oldest first, each up to its pending quantity.
5. Enter the quantities (or **Request all pending**), then **Save as draft** or **Submit request**. A submitted request counts as already requested.
6. **Quantity check** (System setup › `material_request_pending_check`): **yes** = a material can never be more than pending and only the orders' materials can be requested; **no** (while BOMs are being corrected) = more than pending is allowed (shown in amber) and **Add material** adds any raw material.
7. The store confirms it in [Material Requests to Confirm](/material-request/draft-list): first choose the **From location** (mandatory; the page then shows that location's stock and batches), pick the batches and approve (the stock moves to production) or reject (the quantity becomes pending again). The store can send less than requested, never more.
8. **From the mobile app:** the **Material Request** icon on the app's home screen does the same with the app login: the open orders with **To request / Partly / Requested / Issued** counts, tick orders, **Request materials**, choose the work center and shift (the production location comes from the orders; the store chooses the From location when it transfers), check the quantities against the stock in the stores (shown in red when they have less) and **Save draft** or **Submit request**. **My requests** lists the user's own requests as Draft, Requested, Partly issued or Issued. The store confirms them here as usual. The icon is switched on per company (store app icons); a user whose app access is set by hand needs it ticked in App access.

## Stock transfer between warehouses or branches
Keywords: stock transfer, move stock, transfer warehouse, branch transfer, inter branch
- Between warehouses: [New stock transfer](/product-transfer/create).
- Between branches: [New inter-branch stock transfer](/inter-branch-stock-transfer/create).

## Opening balances (when starting on the system)
Keywords: opening balance, opening stock, start system, migrate, opening pdc, opening supplier
- Customers' opening invoices / balances: opening customer screens; suppliers: [New supplier opening balance](/opening-balance-supplier/create).
- An opening invoice number with the same amount can be entered once per company. Re-uploading the same Tally or Excel file is safe: lines already in (same number and amount, for any customer) are skipped and listed with the customer who has them, so nothing shows as outstanding twice. The same number with a different amount (a part balance, a credit note) is allowed. To correct an opening balance, delete it on the [opening balance list](/other-invoice) and enter it again.
- Opening PDCs: [customer](/opening-pdc-customer/create) and [supplier](/opening-pdc-supplier/create).
- Opening stock: [Warehouse opening stock](/warehouse-opening-stock/create). Employees: [New employee opening balance](/employee-opening-balance/create).

## Payroll
Keywords: payroll, salary, wps, payslip, run payroll, salary calculation, leave, increment, final settlement
1. Set each employee's salary in [New Payroll](/payroll-create) (and allowances, increments later in [Add Increments](/payroll-increment-create)).
2. Each month: [Create Payroll Calculation](/payroll-calculation-create), check it in [Payroll calculation](/payroll-calculation-index), confirm it and export the WPS file.
3. Leaving staff: [Final settlement](/final-settlement-create). Loans to employees: [New loan](/loan-create).
4. Cancel an approved leave (e.g. unpaid leave to be taken as annual leave instead): [Leave applications](/payroll-leave/application), status Approved, **Cancel leave**, give the reason. Only while no payroll covering its dates has been calculated; its dates are then free for a new application. Annual leave goes through its own settlement.
5. Increment approved with a wrong effective date or amount: open it in [Increments](/payroll-increment-index), **View**, **Undo approval**. The salary goes back to what it was, its arrears are removed and it becomes a Draft: **Edit** the date or amounts and **Approve** again (arrears for months already paid are worked out again), or **Cancel increment**. Not possible once a payroll has been calculated with the new salary (delete that calculation first if it is not confirmed).
6. **Round off to 25 fils:** add an allowance named **Round Off** (type Allowance, with its GL, e.g. salary expense) in Allowance Master. From then on, each employee's net pay is rounded to the nearest 25 fils (6,133.33 becomes 6,133.25, 6,133.40 becomes 6,133.50): a payroll as soon as it is calculated, a leave or final settlement when it is confirmed, and leased staff when their calculation is made. The difference (plus or minus) shows on the payslip as Round Off and posts to that GL. A payroll confirmed before is rounded when it is remitted. Without the allowance nothing is rounded.
7. **Remit** (Payroll calculation, **Remit**): pays WPS and non-WPS employees together. WPS employees are grouped by WPS entity and payment source (Dr WPS payable, plus the WPS charge). Non-WPS employees are grouped by payment source and posted Dr non-WPS payable / Cr the payment source. For a non-WPS employee only what is still owed is paid (part may already be paid from Employee payments); **Detail** on a non-WPS row shows each employee's net, round off, already paid and the amount paid now. Every employee needs a payment source with a GL.

## Fixed assets and depreciation
Keywords: asset, fixed asset, depreciation, dispose asset, sell asset
1. Asset categories with their GLs: [Asset types](/asset-type).
2. Add an asset: [New asset](/assets-create). Run depreciation monthly: [Run depreciation](/depreciation-create).
3. Sell or dispose from [Fixed assets](/assets-index).

## Production
Keywords: production, bom, bill of materials, production order, manufacture, recipe
1. Define the recipe: [New BOM](/bom/create). **Quantity made** is how much the recipe makes, in the BOM unit, for example **50** KG of dough. Enter the components and by-products for that quantity; each line also shows its quantity per 1 unit. Productions, production orders, the plan and material requests scale the lines to the quantity produced: line × quantity produced ÷ quantity made. Existing BOMs have quantity made 1. To switch one to a batch, edit it, change **Quantity made** and enter the component quantities for that batch together.
2. Plan: [New Production Order](/production-order/create) or the [production plan](/production-plan). An order is made in a **packing unit** of the product (Units › Packing unit ticked): only those are listed, on the web and in the app. A product with none cannot be ordered until one of its units is ticked as a packing unit.
3. Record what was produced: [New Production](/production/create). Productions whose component cost moved too much wait in [Production Approvals](/production/approvals).
4. Component batches: under each component's quantity, click the batch line to choose the lots and quantities. The chosen batches are kept with the production (also while it waits for approval, and back on the form if it is rejected) and the view's **Stock Consumption** tab marks them **selected**; components without a choice use the oldest batch first.
5. Correct a confirmed production (quantity, components, by-products such as damaged quantity): [New Production Adjustment](/production-adjustment/create) > **Quantity correction**. A production that uses shift items can be corrected once End Shift has included it (End Shift still sets its shift items); a production with no shift items can be corrected at any time. If End Shift left a production out (it shows under "open productions from another date" on End Shift), choose **Include them in this close**. Productions with no shift items that were left out are closed automatically at the next End Shift of their shift, or when they are confirmed. In a correction, the small blue figure under each component and by-product quantity is what the BOM uses for the corrected produced quantity (plus damaged), and **Use BOM quantities** fills them in. Changing a pending production's shift on its edit or confirm page also moves it to that shift's current date; it can't be moved onto a shift already closed for its day (enter it as a Late production instead). A shift with any production of its day (confirmed ones too) can't be skipped: close it with End Shift so those productions get the shift hours and labour. [Reopen a shift](/shift-reopen) works on your production location's own closes, and an old-style reopen only reopens the productions of the work day being reopened.

## Production planner (schedule, urgent orders, clubbing, schedule report)
Keywords: production plan, production schedule, production calendar, planner, urgent production, priority, club orders, same item, changeover, line capacity, how busy production, schedule report, share schedule
1. [Production planner](/production-plan) places every open production order on the days and lines of its production location: **Timeline** (lines × days, drag a bar to another day), **Calendar** (month), **List**, and **History** (sales order lines planned into production orders, with their real status: not started, in production, completed, cancelled).
2. **Order of work**: urgent, then high, then normal; orders already started first; then the earliest **needed by** date (the sales order's delivery date unless set on the order). Click an order to change its priority: before saving, the planner shows which other orders move and whether any become late.
3. **Clubbing**: orders of the same item at the same location needed within a week run one after another on the same line (one set-up). When planning sales orders, **Club the same items into one order** makes one production order for all those lines.
4. **How long an order takes**: what is left ÷ the item's daily output at that location — set on the order (**Daily output**), otherwise learned from the last 120 days of productions; with nothing known an order counts as one day. **Lines & days** sets how many lines each location runs side by side and its working days.
5. An order dragged to a day (or given a day under **Keep on a day**) stays there when the plan changes; **Let the planner place it** releases it. **Save schedule** stores the plan so the report and everybody see the same dates; it is also saved after every change and after new orders are planned.
6. **Planner insights** list late risks, orders starting within 3 days without their materials requested, overbooked or free days, separate runs of the same item, sales order lines waiting to be planned, and items with unknown daily output. Click one to see its orders on the timeline.
7. **Schedule report** (top right): how busy each location's lines are per day, what needs attention, the schedule by line and the order list. **Print / PDF**, or **Share with management**: a link (30 days, no login) to a copy of the report as it is now, by WhatsApp or email.
8. Needs SQL 68 (plan columns and tables) for saving priorities, days and settings; without it the planner still shows the schedule.
9. **The cards on top open what they count**: Open orders (list), Lines booked (timeline), Late risk, Urgent and Materials short (the list of those orders), Changeovers saved (the clubbed runs), Waiting to plan (Plan sales orders). **Show all orders** clears the filter.
11. **Schedule history** (needs SQL 116): every change of an order's schedule is kept: scheduled, each move (the order itself was changed, another order pushed it, it was not started on its day, lines / days changed), when the plan starts to finish after the needed-by day and when it is back on time, with who and when. Moving an order (drag or **Keep on a day**) asks for a **reason**, kept with the move. Open an order to see its history and its first plan; the List shows **+N days vs first plan**, and **Planner insights** list the orders now finishing later than first planned.
12. **History** tab: per planned line the first planned finish (and now, if moved, with how many moves), needed by, the day it was finished (last production) and the result: on time, or days late against the needed-by day and against the first plan (for open orders: as planned now).
10. **Materials short**: the stock at each production location is handed out to the open orders in their planned order; an order whose components are not all there shows a box icon on its bar, **Short** in the list, and what is short (and how much is in other locations) when you open it. Semi-finished items that are short have to be made first.

## Plan sales orders (order by order, priority, start day, materials)
Keywords: plan sales order, production plan create, customer order priority, urgent customer order, schedule from sales order, raw material available, semi finished available, materials ready
1. [Plan sales orders](/production-plan/create) lists the sales orders still to be produced **order by order** (earliest delivery first), with their lines under each order.
2. On each order set **Priority** (Normal / High / Urgent), **Needed by** (the delivery date by default) and **Start on** (required, today or later): the day production starts, kept on that day in the planner and the plan later moves are measured against. **Plan order** fills in all that order's lines with what is still needed (and the location when there is only one).
3. **Materials** on each line shows whether the raw materials and semi-finished items are in stock at the chosen location: lines being planned take the stock first, the most urgent and earliest-starting first, and what is already booked for open production orders is not counted. It shows what is short, how much is in other locations, and for a semi-finished item its open production orders (or that none exists yet). The order shows **Materials ready**, **Materials short** or **Semi-finished to make first**.
4. **Create production orders**: the priority, needed-by and start day go to the planner and the order is kept on its start day. Lines of the same item are clubbed only when they start on the same day.

## Projects: how it works (overview)
Keywords: project flow, how projects work, project process, project overview, how does project management work, agency, content, deliverables flow, retainer flow
1. **Set up once** in [Project settings](/pm/settings): the deliverable types (Video, Image, Reel...) and the workflow stages each goes through (for example Concept > Script > Shoot > Edit > Client review > Approved > Posted).
2. **Create the client project**: [Client projects](/pm/projects) > **New project** - client, type (monthly package or one-off job), the package (how many of each deliverable per month), fees, team, how the client approves (link or WhatsApp), and milestones for a one-off job.
3. **Plan the month**: on the project, **Plan a month** creates that month's deliverables from the package. Give each a due / post date and an assignee. **Add deliverable** for extras; **Update month** tops up to the package numbers.
4. **Client approves the plan**: **Send calendar link** or **Calendar by WhatsApp**; the client approves or comments per item without logging in.
5. **Team does the work** from [My Work](/pm/my-work), moving each deliverable through its stages with comments and time. Videos to film are booked in [Shoots](/pm/shoots); marking a shoot done moves its videos on.
6. **Client approves the finished items** by link or WhatsApp, item by item.
7. **Publish**: [Social publishing](/pm/social) schedules or posts to the client's Facebook / Instagram (connect their accounts once).
8. **Bill**: [Billing](/pm/billing) lists monthly fees, extras and milestones due; **Create draft invoice** makes the invoice drafts for accounts.
9. **Keep track** on the [Projects dashboard](/pm/): active clients, items stuck longer than their stage's target, waiting on clients, shoots in the next 14 days, team workload, recent activity.

**Who sees what:** each Projects screen is its own menu (Projects Dashboard, Client Projects, My Work, Shoots, Project Billing, Social Publishing, Project Settings). Give each person only what they need in [User Access](/user-access-list) - for example a team member: My Work and Shoots; an account manager: also Client Projects; accounts: Project Billing.

## Projects: create a client project
Keywords: project, new project, client project, package, retainer, project management, pm
1. Open [Client projects](/pm/projects) and click **New project**.
2. Fill the client, project type (monthly package or one-off job), the package (how many of each deliverable type per month), fees, team and approval channel (link or WhatsApp). Add milestones with **+ Milestone** for one-off jobs.
3. Save. The project page shows the board of deliverables.
Deliverable types and their workflow stages are set in [Project settings](/pm/settings).

## Projects: plan a month / create the schedule
Keywords: schedule, plan month, project schedule, content calendar, deliverables, calendar, create schedule after project, monthly plan
1. Open the project from [Client projects](/pm/projects).
2. Click **Plan a month**, pick the **Month**, check how many of each deliverable type (filled from the package) and click **Create the month**. This creates the month's deliverables.
3. Give each deliverable a **Due date** / **Post date** and an assignee (open it from the Board, List or Calendar view). Use **Add deliverable** for extra items and **Update month** to add more up to the package numbers (it never deletes).
4. Send the plan to the client for approval: **Send calendar link** (or **Calendar by WhatsApp**).
5. The team works from [My Work](/pm/my-work); videos that need filming are booked in [Shoots](/pm/shoots).

## Projects: shoots, approvals, billing, social posts
Keywords: shoot, shooting, crew, approval, client approval, billing project, invoice project, social media, post, instagram, facebook
- Shoots: [Shoots](/pm/shoots) > **New shoot**: date, location, crew and the videos it covers. Marking it done moves those videos on.
- Client approvals go out by link or WhatsApp from the project page; the client approves or comments per item.
- Billing: [Billing](/pm/billing) lists monthly fees, extras and milestones to invoice; **Create draft invoice** makes job invoice drafts.
- Social: [Social publishing](/pm/social) > **New post**: schedule or publish to the client's Facebook / Instagram (connect the accounts there first).

## Warehouse (WMS): receiving, CBM, damage, storage billing
Keywords: wms, warehouse management, asn, receive, receiving, grn, cbm, volume, dimensions, length width height, damage, damaged, damage photo, storage charge, w/m, weight or measure, tariff, gdn, delivery
1. Receive against the ASN. Enter dimensions in **cm** (or switch **Dimensions in** to **m**): Unit CBM = L x W x H fills itself; the line under the table shows the total CBM being received. Unit weight and gross weight (kg) are on each line.
2. Damaged goods: set the damage quantity, choose the **Damage reason** (required; "Other" needs remarks) and attach **photos** (up to 8; on a phone the camera opens). The GRN shows the reason and the photos.
3. Reports (WMS > Reports): **CBM in / out / on hand** (per day, with cumulative CBM-days), Stock on hand, Inbound / outbound, GRN and Deliveries (GDN) all show CBM; GDN uses the CBM of the cartons actually picked.
4. Storage is billed per lot on what stayed in the warehouse each day (CBM-days, free days, monthly average, slabs). Tariff basis **W/M** charges the higher of the CBM and the tonnes (1,000 kg = 1 CBM).

## Page says "No access"
Keywords: no access, access denied, 403, cannot open page, not allowed, permission
The page belongs to a menu you have not been given. Ask your admin to tick that menu for you in [User Access](/user-access-list); it applies within 5 minutes.

## Leads (CRM)
Keywords: lead, leads, crm, enquiry, prospect, follow up, lead activity, calls report, meetings report, salesman activity, lead owner, website
1. [New lead](/leads/create): company, contacts and the first activity. Leads from Meta forms and WhatsApp come in automatically.
2. Follow them up from the [Leads list](/leads-list) and the leads dashboard.
3. Website enquiries (the form on www.mobiz.ae) also arrive automatically, for the company set as WEBSITE_LEAD_STORE_ID: a lead with lead type "Website", the contact, and a "Website enquiry" activity with a follow-up for the next day. Each one is also emailed (WEBSITE_LEAD_EMAIL) and kept in the website_leads table.
4. Prospect profile on each lead: Category, Size, Emirate / presence, the need question (e.g. "Needs Arabiio?" with YES / NO / MAYBE / ADD TO FUTURE PIPELINE), Budget signal, Why it qualifies, Who to ask for, Instagram, and LinkedIn on each contact. The lists and the question are set on the leads page under Settings → Lists; Lead Status = Settings → Stages; Lead Source = Sources.
5. **Export Excel** (leads page) downloads the leads in the list, with the filters applied (or only the ticked ones: Export selected). The workbook has a Leads sheet (Category, Company, Size, Emirate / presence, Needs …?, Budget signal, Why it qualifies, Who to ask for, Contact 1, Contact 2, Instagram, Lead Status, Lead Source, Assigned to, Lead owner, value, follow-up and activity columns, Lead ID), dropdowns from your lists, colours for the need answers and overdue follow-ups, a Summary sheet (counts and value by stage, need, category, source, size and assignee) and a Lists sheet.
6. **Import**: upload the same layout (Import → Download the import template, or an exported file). A row with a Lead ID updates that lead — filled cells change it, empty cells leave it as it is, and contacts not already on the lead are added. A row without a Lead ID is a new lead. Nothing is saved until you confirm the preview. The old template (Company Name*, …, Contact Name / Email / Phone / Role) still imports.
7. **Lead owner**: a new lead belongs to the user who adds it, unless another owner is picked. The leads page lists and filters by **Lead owner** (Any owner / a person / No owner; **My leads** card), and the Team card counts leads per owner; Assigned to is still a filter and shows under the owner when it is someone else. **Company TBC**: tick *TBC (to be confirmed)* next to Company name when the company is not known yet — the lead is shown by its contact's name with a TBC tag, and any number of leads can be TBC (no duplicate warning, also on import). **Company website** is on the lead form (shown as a link on the lead, in the leads page and in the Excel export / import).
8. **[Activity report](/leads/activity-report)** (button on the leads page): calls, meetings, WhatsApp, emails, follow-ups and notes per salesperson for Today, This week, Last week, This month, Last month or any dates, with the leads worked on and the new leads. **Count by Lead owner** (whose leads) or **Logged by** (who logged the activity). A trend by day / week / month; click any number to see those activities; **Excel** exports both. Log every call and meeting on the lead (Log activity) so it counts.


## Approvals and notifications
Keywords: approval, approve, pending approval, notification, bell, alert
- Waiting items appear in the bell (top right) and as a pop-up at the bottom right; click one to open it.
- Who is told about what: [Notification rules](/notification-rule).

## Van stock request: approve, load, cancel
Keywords: van request, van stock request, load van, van loading, stock to van, cancel van request, product transfer, vs number
1. The salesman requests stock from the app (or the office makes a Product Transfer).
2. Approve it in [Van requests pending](/vanrequest-pending): set the approved quantities and the warehouse. Nothing moves yet.
3. The salesman confirms the load in the app (or **Confirm** on the Product Transfer list): the goods go into the van in the line's own unit and, for companies that keep inventory, leave the warehouse at the same moment (chosen batch first, then the oldest).
4. To cancel: on a pending request use **Cancel request** on the approval screen; on an approved or loaded one open it from [Approved](/vanrequest-approved) / [Confirmed](/vanrequest-confirm) and use **Cancel request** (reason required). A loaded request gives the goods back from the van to the same warehouse batches, only if the van still holds them all - otherwise make a van offload request.

## Day close (van sales)
Keywords: day close, salesman day close, van, route, settlement, salesman cash
1. The salesman closes the day from the app; it waits in pending day close approval.
2. Accounts checks cash, cheques and expenses and approves it. Salesman expenses are approved in [Expenses to approve](/pending-expense).

## Company documents and expiry
Keywords: documents, document expiry, trade licence expiry, expired documents, renew document, document type, dms, tenancy, insurance
1. Open [Documents](/documents-index). The top shows how many are expired, expiring in the next 30 days, valid, without expiry date, and renewed (history); click one to list only those. **Renew next** lists the most urgent.
2. **Add type** adds a document type (Trade licence, Tenancy contract, Insurance…) on the spot; click a type to list its documents.
3. **New document** adds one with its reference, issue and expiry dates, the **responsible** person and how many days before expiry to remind (empty: 30); attach the files.
4. **Renew** (on any document, expired or not, so you can renew early) opens a form: new reference, issue date, new expiry (suggested from the same term as before), renewal cost, files and notes. The renewed document becomes the current version; the old one is kept in the history with who renewed it and when.
5. Click a document to open its page: the details, the files (add or remove), **Responsible & reminder**, and the **Renewal history** with every version, its dates, cost and files.
6. The **expiry calendar** shows the next 12 months; click a month to list what expires then. The top also shows what was spent on renewals this year. **Export CSV** downloads the rows shown.
7. **Expiry alerts**: in Store settings, setup, turn on `document_expiry_alerts`. Every morning (08:15) the responsible person (or the admins and operations managers when there is none) gets a notification and an email at the reminder days before expiry, 7 days before, on the day and once after it expires.
Expired documents and those expiring in the next 30 days also show on the dashboard under **Needs attention**.

## Expense types and asset types: which GL
Keywords: expense type, employee fines, deduction code, recover from salary, expense GL, asset GL, accrual GL, GL locked
- **[Expense types](/expense-type)**, General: a cost of the company. Choose an **Expense** account.
- Expense types, **Employee**: paid by the company but recovered from the employee's salary (fines, damages, personal charges). Choose the **deduction code**; the type posts to that deduction code's GL, there is no separate GL to choose. The payment debits that account and the payroll deduction credits it, so nothing stays as a company expense. Give the deduction code (Allowance master) an **asset** account such as "Employee fines recoverable": its balance is what employees still owe.
- **[Asset types](/asset-type)**: the Asset GL is an **Asset** account; the Expense GL (where the monthly accrual goes) is an **Expense** account, needed for every kind except General.
- Every GL must be a posting (Normal) account of the company. Names are unique per kind.
- Once a type has payments, purchases or accruals, its GLs (and an asset type's kind) are fixed and it cannot be deleted: changing the GL would leave the past entries on the old account. Make a new type, or ask support to move the past entries.

## Asset types: attach the policy or contract and get expiry alerts
Keywords: asset type document, insurance policy, annual rent, tenancy, licence renewal, prepaid expense, renewal alert, paid till
Renewable asset types (insurance, rent, licence, tenancy, sponsor fee…) are bought every year through a purchase. Their paper is kept in Company documents, which sends the expiry alerts. Link the two once:
1. Open [Asset types](/asset-type) and click the **paperclip** on the row.
2. **Add a new document**: type, reference / policy no, start date, expiry date (suggested one year after the start), responsible person, days before to remind (empty: 30) and the files. Or **Link one already in Documents** to pick an existing one.
3. The **Document & expiry** column then shows the document (click it to open it), how many days are left (green, amber within the reminder days, red when expired) and **Paid till**: the last month the purchases of this asset type cover, with the last purchase. A ⚠ means no file is attached yet. **×** unlinks it (the document stays in Documents).
4. At renewal, make the purchase as usual: after saving, the purchase page opens at **Renewal documents** (see below). You can also **Renew** the document on its own page; the new version stays linked to the asset type.
The alerts are the usual document expiry alerts (turn on `document_expiry_alerts` in Store settings, setup); the message names the asset type.

## Purchase documents and renewals
Keywords: purchase attachment, attach supplier invoice, purchase document, purchase file, renew insurance from purchase, renewal document, policy renewal
1. **Attach files** to any purchase: on the purchase form use **Attach documents** (supplier invoice, policy, contract…; PDF, pictures, Word, Excel, e-mail; up to 10 files, 20 MB each), or later on the purchase page under **Documents** → **Attach**. Click a file to open it; **×** removes it from the purchase.
2. **Renewals**: when a purchase has a renewable asset type (insurance, rent, licence… see Asset types), its page shows **Renewal documents** with the item's current document and expiry. "Ends before the period paid" means the document runs out before the months this purchase pays for.
3. **Renew document** asks for the new reference / policy no, start and expiry date (suggested from the purchase's accrual months), responsible person, reminder days and the new file. Tick **Also copy this purchase's files** to put the purchase's attachments on the document too. The old version stays in the history; the expiry alerts follow the new date; the document page shows the purchase it came from.
4. With no document yet, **Add document** does the same and links it to the asset type.
5. After saving a purchase whose renewable item has no document, or one that ends before the period paid or expires soon, the purchase page opens straight away so you can renew it.

## Expense receipts: attach a document or picture later
Keywords: expense receipt, expense document, expense picture, attach receipt, expense image missing, add documents
1. Open the expense: from [Expenses to approve](/pending-expense) (pending) or from the [Expense report](/expense-report) (any status, also approved).
2. In **Documents**, choose the files (pictures, PDF, Word, Excel; up to 10 at a time, 10 MB each) and press **Add documents**.
3. Attaching a document does not change the amount, the approval or the accounts, so it works on approved expenses too.
4. To find expenses that still have no receipt: in the [Expense report](/expense-report) set **Documents** to "Without documents". Those rows also show a "no document" mark.

## "Missing GL Link" or a screen refuses to save
Keywords: missing gl link, error, cannot save, gl not found, setup missing
"Missing GL Link: X" means the account for X is not set. Most are tick-boxes on the account in the chart of accounts (Card clearing, Rebate, PDC receivable ...). Inventory GLs are in Product setup; the default cash and bank are in Banks; trade debtors / creditors are in the system setup (ask Mobiz support). If you are not sure, ask Mobiz support with the exact message.

## Discounts: percentage or amount
Keywords: discount, discount percentage, discount amount, discount type, percent discount
Every sales screen, print and the mobile app show the discount the same way:
- A **percentage** discount shows the percent and what it comes to: "Discount (10%): 25.38". While entering, the line under the discount box shows "10% of 253.75 = 25.38".
- An **amount** discount shows the amount; while entering, the line shows what percent of the total it is ("= 9.98% of 253.75").
Choose **Percentage** or **Amount** in Discount type, then type the value (10 for 10%, or the amount).

## Freight: ports and airports
Keywords: freight, port of loading, port of discharge, place of receipt, place of delivery, UN/LOCODE, IATA, airport code, port code
On a shipment, the four place boxes (place of receipt, port of loading, port of discharge, place of delivery) suggest standard codes as you type:
- **Sea FCL / LCL**: sea ports by UN/LOCODE, e.g. type `jebel` or `AEJEA` → "Jebel Ali, AE (AEJEA)". Shanghai's sea port is CNSGH (CNSHA is now Shanghai Hongqiao airport).
- **Air / Courier**: airports by IATA code, e.g. `DXB` or `dubai` → "Dubai International Airport, AE (DXB)".
- **Road**: your own port list.
Type at least 2 letters: a code, a name, a city or a country, and pick from the list. If you type and move on without picking, an exact code (e.g. `aejea`) or an exact name (e.g. `jebel ali`) is changed to the standard value by itself; anything else stays as typed and the box turns amber ("not a standard code"), which is fine for an inland place.
The same suggestions are on:
- **ASN** (create / edit): each container row now has Shipping line, Port of loading, Port of discharge and ETA; ports suggest sea ports and airports together. An ASN created from a freight shipment takes these (and the container type, when its name matches the size, e.g. 40HC) from the shipment.
- **Export invoice** (sale confirmation, export details): Port of loading / exit and Destination port follow Mode of transport (Air → airports, Sea → sea ports, Road → none).
Customs documents keep the company port list, since customs declarations use their own port codes.

**Freight invoice**: when a shipment is billed (shipment → Bill → job order → Invoices → New), the printed invoice shows a block per shipment: job no, customer reference, HBL / MBL (HAWB / MAWB for air), shipping line or airline, vessel / voyage or flight, ports, ETD / ETA, bill of entry and cargo (containers, packages, weight, CBM). Warehouse invoices print as before.

## Sales invoice print layout (classic or modern)
Keywords: invoice print, print format, invoice layout, print with logo, modern invoice, classic invoice, tax invoice print
The sales invoice print (**Print** on a sales / POS invoice, page vanrsale/…/print_logo) has two layouts:
- **Classic**: the original layout. Every company uses it unless set otherwise.
- **Modern**: a standard tax invoice layout: logo, company name, address and TRN at the top; customer name, address and TRN, and the invoice number, date, reference and PO in two boxes; per line the unit price, taxable amount, VAT % and VAT; totals before VAT, VAT and total payable; amount in words and bank details. Export / foreign-currency lines, discount, round off and QR show when they apply. The "Goods received in good condition" signature line shows only when the invoice has stock items, so service invoices (software, cloud, support) don't have it.
The layout is set per company by Mobiz support: admin site > company > Setup, key `sales_invoice_print_format` = `modern` (leave it out, or `classic`, for the original layout).

## POS sale: new or edited product not in the list
Keywords: pos sale, product not showing, new product, product list refresh, edited product, pos create
Products of type **Expense** or **Asset** are not listed in POS or sales orders: they are what the company buys or owns. A charge you bill to customers, such as shipping or documentation charges, is set up as a **Service** with a revenue account and the 5% tax. Keep a separate Expense item for the same charge when you pay it to a supplier.

On [POS sale](/pos-sales/create) the product list refreshes by itself when you come back to the tab (for example after adding or editing a product in another tab), at most every 15 seconds. To refresh straight away, press the ↻ button next to **Product** in the item table. Lines already entered keep their product, unit, rate and quantity; new lines use the latest list. If the refresh fails, the reason shows next to the button.

## Production orders list (active / closed)
Keywords: production order list, active production orders, closed production orders, open order, close order
[Active production orders](/production-order/list/active) and [closed production orders](/production-order/list/deactive) show 100 orders per page, newest first. Search by production no or product, or pick a date range. **Close** moves an order to the closed list; **Open** brings a closed one back.

## Journal report: find an entry by reference
Keywords: journal report, reference no, find journal, voucher reference, search reference
In the journal report, click **Search Reference No**. It shows the 30 most recent references; type part of a reference number or narration to find older ones (still newest first). Pick one to show its lines.

## Employee punch detail (attendance machine)
Keywords: punch detail, attendance, punches, attlog, biometric, machine punches, employee punches
The punch detail of an employee shows one date range at a time, the last 31 days by default. Change **From** / **To** and click **Show** for another period. Each punch shows the time, the name on the machine and the machine.

## Sales commission: New is greyed out
Keywords: sales commission, commission calculation, new commission, waiting for approval
**New** on [Sales Commission](/sales-commission) is greyed out while a calculation is **Waiting for Approval**. Approve or reject that one first, then New is available again.

## Approve or reject an invoice from the mobile app
Keywords: invoice approval, approve invoice mobile, approval app, awaiting approval, manager approval, push notification, reject invoice app
When an invoice needs approval (cost above price, discount above VAT, credit limit / days, scrap sale), the chosen approver gets a push notification in the Mobiz app as well as the bell on the web. Tap it, or open **Invoice Approvals** in the app: it shows the reason, the customer's credit, totals and the lines (loss lines in red). **Approve** needs remarks and posts the invoice; **Reject** needs a reason and cancels the invoice (stock and sales order lines are released). It is the same approval as the web page [Invoice approvals](/invoice/approvals): whichever is used first counts. The person who made the invoice is told in the app and on the web.

## Cheque & Cash Requests (Rentbiz)
Keywords: cheque request, cash request, landlord, tenancy contract, rent cheques, tenant cheques, ejari, rent instalment, rentbiz
[Cheque & Cash Requests](/rent-requests) keeps the cheques and cash payments of tenancy contracts and makes the monthly requests to the landlord.
1. **New contract**: tenant, building, unit (and optional contract dates, remarks), then one line per cheque (cheque no, date, amount, bank, details such as "Rent - 2nd instalment"). **Add line** copies the previous line (date, amount, bank, details) with the next cheque number. For Ejari / VAT / deposit paid in cash or by transfer choose **Cash deposit** or **Bank transfer**. Each contract gets its own number (RC-00001 ...). Or **Import Excel** with the columns of your contracts sheet (template in the import window); lines already entered are skipped and imported lines are grouped into contracts by tenant + building + unit.
   The **Contracts** tab lists every contract; **View / edit** opens it. Lines already sent to the landlord are locked (shown with their request and Sl.No), and then tenant, building and unit cannot be changed either; the other lines can be changed, added or removed. A contract can be deleted only while none of its lines is sent.
2. Pick the month. **Generate requests** makes the Cheques Request and the Cash Request of every line of that month not sent yet: the first time batch 1 (CHQ-NOV-26/1, CSH-NOV-26/1), lines added later for the same month go into batch 2, 3 ...
3. Sl.No is per month: the month's first request starts at 1 (cheques first, then the cash lines); a later request of the same month continues after the last Sl.No of that month. **Settings** holds the landlord's name shown on the requests.
4. **Print** (A4 landscape, with signature lines) or **Excel** each request for the landlord.
5. A line in a request is locked. If the last request was generated by mistake and not given to the landlord, **Undo** it: its lines wait again and the Sl.No are given back.
When importing your old sheet, fill **Already sent to the landlord up to** with the last date already sent from Excel: those lines are kept as "sent before" and are not requested again.

## Product Setup: accounts each product type needs
Keywords: product setup, product type, inventory gl, cogs gl, missing gl link, purchase not confirmed, missing account, finished, raw materials
[Product Setup](/product-setup) sets the accounts used when products of each type are bought and sold:
- **Inventory Required = Yes**: the **Inventory GL** is needed (purchases go into stock).
- **COGS Required = Yes**: the **Cogs GL** is needed.
- A goods type (Finished, Semi-Finished, Raw-Materials, By-Product, Consumables) with **Inventory Required = No**: the **Cogs GL** is needed, because its purchases are posted straight to it (bought and sold on without being kept in stock).
The setup cannot be saved with a needed account missing, and the list has a **Setup check** column: a type marked in red has an account missing or deleted, and purchases / sales of its products are refused (with the reason) until it is set.

## Subscription ended: signed out of the ERP
Keywords: subscription expired, access paused, no access, signed out, renewal, allow access
When a company's subscription end date has passed and **Allow access** is No (Mobiz admin site), its users are taken to the "Access paused" page and signed out, on their next page and not only at login (users already signed in are included, within 5 minutes). Once Mobiz renews the subscription or sets Allow access to Yes, users can sign in again straight away. With Allow access Yes, users see the expired alert at login and then carry on.

## Login: too many wrong passwords
Keywords: login, wrong password, too many attempts, locked, try again
After 5 wrong passwords for the same e-mail within a minute, the login page asks to wait a minute before trying again. A correct login clears the count. Forgotten passwords: use **Forgot password** on the login page.

## Fund flow statement
Keywords: fund flow, funds flow, working capital, sources and applications, funds from operations
Accounts › Cash flow statement › **Fund flow** (or open `fund-flow-statement`). It shows, for the period, where working capital came from and where it went:
- **Sources of funds:** funds from operations, sale of non-current assets, long-term loans raised, capital introduced.
- **Applications of funds:** funds lost in operations, purchase of non-current assets, loans repaid, drawings and dividends.
- **Net increase / decrease in working capital**, checked against the **schedule of changes in working capital** (each current asset and current liability at the start and end of the period).
- **Funds from operations:** the net profit, plus the items that did not involve working capital (depreciation, write-offs), and the same figure by section of the profit and loss.

Working capital is every Current asset and Current liability as filed on the balance sheet, with cash and bank. Nothing to set up: to move an account between current and non-current, change it on the balance sheet (its section, or its group in the chart of accounts). Click a line to see its entries; Excel exports the three tables. Anyone with the Cash flow statement menu can open it.

## Task list (who does what, and when)
Keywords: task list, my tasks, overdue tasks, due today, reassign task, change due date, unassigned tasks
1. [Tasks](/task-list) groups every open task by when it is due: **Overdue**, **Due today**, **This week**, **Later**, **No due date**. Each task shows its job, mark, client and who has it.
2. Click **Mine** for your own tasks, **Unassigned** for tasks with nobody on them, **Completed (30 days)** for what was finished recently. Search, or filter by person and job type.
3. The person icon next to a task reassigns it or moves its due date (managers and accounts). The person gets a notification and the job's log records the change.
4. **Work** opens the job workspace to start or complete the task.
## Jobs list and the job page
Keywords: jobs, job list, job progress, job page, tasks, overdue job, job billing, work on tasks
1. [Jobs](/jobs) lists every job with its progress (completed tasks out of all tasks), the next task with who has it and its due date, and how much is invoiced. Click **In progress**, **Overdue**, **Not planned** or **Completed** to filter; search by job, client, mark or quotation; filter by job type or person.
2. A job is created from an approved quotation (Quotations › ⋯ › **Create job**).
3. Open a job to see the mark, client, quotation, job type, start and expected finish, the progress ring and the value, invoiced and collected amounts. Each activity shows its tasks (done, due, overdue, who has it), its fee and invoicing, and its documents. **Activity** on the right lists what happened last.
4. **Work on tasks** opens the job workspace where tasks are started, completed, reassigned and documents added. **Invoice** (accounts users) and **Purchase** are at the top.
## Make or change a quotation (jobs / trademarks)
Keywords: new quotation, quotation builder, edit quotation, quotation line, service, trademark quotation, VAT, send for approval, approve quotation, create job from quotation
1. **New quotation**: search the client (contacts and trademarks load), set the validity (30 days by default), fast track and remarks. **Start from an earlier quotation** copies the lines of one of the client's quotations.
2. **Add a line** for each mark and service: choose the service (job type) and its stages fill in with their standard fees and VAT. Choose the trademark (its class and country fill in; **+ New trademark** opens a new mark for this client, then **reload**), the country, class, currency and the goods / services covered.
3. Change any stage's amount or untick VAT; the line total and the summary (professional fees, government fees, VAT, total) update as you type. Internal stages are kept but not shown to the client.
4. **Save quotation** saves it as a draft. Open it again to **Save & send for approval** to an approver. The approver opens it and can **Approve**, **Send back** (say what to change) or **Reject** (say why).
5. Once approved: **Proposal** opens the client proposal. When the client accepts, tick the stages they approved and click **Approve stages & create job**.
6. Removing a line deletes it, unless a job was already made from it.

## Send the proposal and get the client's answer online
Keywords: email proposal, send quotation to client, client accept online, client decline, proposal opened, proforma invoice, e-acceptance
1. On an approved quotation, the **Client** box shows the client's answer, each email sent and whether it was opened.
2. **Email the proposal**: the client's email is filled in (add Cc if needed); edit the subject and message and send. The proposal PDF is attached and the email has a button to the client's page. The quotation becomes **Sent**.
3. On their page (the client link, no login) the client reads the proposal and either **accepts** it (name + tick to accept the terms) or **declines** / asks for changes with a note. The quotation's client answer is set, the history records who answered and from where, and the person who made the quotation is notified.
4. **Proforma invoice** opens the redesigned proforma (company details, every line with VAT, total in words, bank details, payment terms) ready to print or save as PDF.

## Quotations list (jobs / trademarks)
Keywords: quotation list, quotation status, send quotation to client, client accepted, client declined, proposal pdf, proforma, create job from quotation
1. [Quotations](/quotations) shows each quotation with its marks, countries, total, validity, internal approval and the client's answer. Click a status above the list to filter; **Waiting for the client** shows approved quotations sent and not yet answered.
2. Search by quotation number, client or mark. 30 quotations a page.
3. Once a quotation is **Approved** internally: **Proposal** opens the proposal PDF; the **⋯** menu has the proforma invoice, **Create job**, and the client's answer: **Sent to the client**, **Accepted by the client**, **Declined by the client**. Each answer is kept in the quotation's change history.
4. A validity date in amber is close (7 days or less); in red it has passed. Accepted, declined or converted quotations are not flagged.
## Jobs & Trademarks dashboard
Keywords: jobs dashboard, trademark dashboard, job progress, overdue tasks, team workload, renewals
1. Open [Jobs & Trademarks](/jobs-dashboard) (or click **Jobs** in the sidebar). The tiles show quotations, approved quotations with no job yet, jobs in progress, overdue tasks, invoices to approve and trademarks; click a tile to open that list.
2. **Jobs in progress** shows each job's progress (completed tasks out of all tasks), its next task, who has it and when it is due. A job with a task past its date is marked overdue.
3. **Needs attention** lists only what is waiting: tasks past their date, quotations and activities to approve, draft invoices, open tasks with nobody assigned, trademarks without a renewal date and renewals already late.

## Job types (job master): the services you sell
Keywords: job master, job type, service, stages, activities, workflow, duplicate job type, switch off job type, fees
1. [Job types](/job-master) shows each service as a card: its stages in order, client approvals and payment steps, the number of stages and tasks, the expected days, the fee and how many jobs and quotations use it.
2. Click a card (eye) to see the **workflow**: every stage with its fee and VAT, time, approval and payment flags, tasks (with the department, sub-tasks, checklists and form fields) and required documents, and the fee summary on the right.
3. **Duplicate** copies a job type with everything under it (for example to make a GCC version of a UAE service). The copy starts switched off: check it, then switch it on.
4. The switch turns a job type off: it is no longer offered on new quotations; existing jobs are not affected. A job type used by jobs or quotations cannot be deleted; switch it off instead.
5. **New job type** / **Edit** open the builder: add the stages in order (the service, group, standard fee, days; whether the client approves before it starts, payment is required, it can be skipped, it shows on the quotation, or it is switched off), the documents to collect, and the tasks in order (department, optional, can skip ahead). **Details** on a task sets its sub-tasks, checklist (with a valid-until date where needed), form fields (text, number, date, choice, long text; required; alert on a value) and reports. Arrows reorder, the copy button duplicates a stage, then **Save job type**.
6. A stage used by quotations or jobs cannot be removed; switch it off instead.

## Trademark classes and activity groups
Keywords: trademark class, Nice classification, class 1-45, goods, services, activity group
1. [Trademark classes](/class-master) lists the classes with goods (1–34) or services (35–45) and how many trademarks and jobs use each. **Load Nice classes** adds the standard classes 1–45 that are missing, with a short description; existing classes are not changed.
2. [Activity groups](/activity-groups) group the stages of a job type (e.g. Government fees, Professional fees) and show which job types use each.
3. A class or group in use cannot be deleted.

## Working on a job's tasks (job workspace)
Keywords: work on tasks, start task, complete task, end task, assign task, hand over, skip ahead, checklist, task form, sub-task, job notes, job documents
1. Open a job and click **Work on tasks** (also the play button on Jobs and **Work** on Tasks). The stages are on the left; the current stage is open. A stage opens when the stage before it is complete.
2. **Assign** (operations, admins, accounts, marketing managers): choose who does a task and by when. The list shows the people of the task's department first. A task can be assigned once the task before it is done.
3. The person a task is assigned to clicks **Start**, then **Complete**. Completing asks who does the next task and by when (unless it already has someone), and notifies them.
4. **Skip ahead** (only on tasks that allow it): the task stays open and the next task is handed over now; complete it later.
5. Open a task's details to tick its **checklist** (with remarks and a valid-until date where needed), fill its **form** (fields marked * are required before completing) and update its **sub-tasks**.
6. Each stage has **Notes** for the team and **Documents** (upload several files at once).
7. A task with a report (e.g. search report) shows a button under it that opens the report filled with the job's details, ready to print or save as PDF.
8. **Add stage** (top) adds a service to the job with its amount, VAT and cost; **Add a task to this stage** adds a task of your own, with a person and due date if you like.
9. **Purchase** and **Invoice** at the top open the job's purchase and invoice screens. Each stage shows its value and whether it is invoiced and paid.

## Invoice a job, buy for a job
Keywords: job invoice, invoice job, part invoice, invoice stages, job purchase, government fee purchase, supplier bill for job
1. **Invoice** (on the job, accounts and admins): one page. The stages still to invoice are ticked with the amount left; untick what is not invoiced now or change an amount for a part invoice. Set the date, invoice type, VAT, bank, currency (and rate), discount and round-off; the totals update as you type. **Create draft invoice** sends it to **Invoices to approve**; the accounts entries are made when it is approved.
2. **Purchase** (on the job): the stages without a purchase yet; stages with a cost are ticked. Choose the supplier, date and bill number, check the quantity, rate, currency and VAT of each line, then **Create purchase**. It is linked to the job's stages.

## Morning digest and document expiry alerts
Keywords: daily digest, task reminder, overdue tasks email, document expiry, POA expiry, trade licence expiry
1. Switch on under System setup › **jobs_daily_digest** = yes.
2. Every morning at 07:30 each person with open job tasks gets an email and an app notice: their overdue tasks, tasks due today and tasks in progress.
3. Admins and operations managers get the team view: overdue tasks by person (with the oldest), and documents expiring in the next 30 days or expired in the last 7: trademark documents with an expiry date and checklist items with a valid-until date (e.g. trade licence, POA).
4. Emails need the company's Store email settings; without them only the app notice is sent.
## Jobs profit and turnaround report
Keywords: job profit, margin, job profitability, revenue by job type, stage turnaround, how long stages take, stuck jobs
1. [Profit report](/jobs-report) (also on the Jobs dashboard): choose the period, and a job type or client if you like.
2. **Invoiced** counts approved job invoices (before VAT); **Costs** the purchases made for the jobs; **Profit** and margin are the difference. Shown by month, by job type, for the top clients and for the 25 biggest jobs.
3. **Stage turnaround**: for each stage, the average time from the first task started to the last one done, and the stages open now with how long they have been open. In red: open longer than 1.5× that stage's usual time (where jobs are stuck).

## Jobs board
Keywords: jobs board, kanban, job pipeline, job stages, ready to invoice, my jobs, overdue jobs
1. [Jobs board](/jobs-board) (also **Board** on Jobs and the dashboard) shows every open job as a card: **To start**, **In progress**, **Ready to invoice** (all tasks done, not fully invoiced) and **Done** (finished in the last 60 days).
2. Each card shows the mark and client, the current stage, task progress, the next task with who has it and its due date. A red edge means a task is overdue. Click a card to open the job.
3. Choose a job type at the top to see its stages as columns (search, filing, publication …) with each job in the stage it has reached.
4. Filter by search, person, **My jobs** or **Overdue**. The page remembers your filters.

## Trademarks
Keywords: trademark, mark, renewal date, application number, registration, trademark status, class, country, logo
1. [Trademarks](/trademarks) lists every client's marks. Click a coloured status above the list to see only those marks, or **Renewal in 90 days** / **No renewal date**. Search by mark, client or application number, and filter by client, country or class. **CSV** downloads what is shown.
2. **New trademark**: the mark and its type (word, logo …), the client (the applicant is the client unless you type another owner), the class and country, and the status. From **Filed** on, the application number and date are required. Add the mark's image on the right.
3. Open a mark to see its lifecycle (New → Filed → Under Examination → Published → Registered), the renewal countdown, the jobs and quotations for it, and the client's other marks.
4. **Update status** on the mark's page moves it to the next stage with the dates of that stage (publication date, registration number and date) and a note. Every change goes into the mark's **Timeline** with who made it.
5. When a mark becomes **Registered** without a renewal date, the renewal date is set to 10 years from the application date. You can change it.
6. A mark used by a job or a quotation cannot be deleted.

## Approve quotations, job invoices, and follow up the next stage
Keywords: approve quotation, quotation approval, send back quotation, reject quotation, approve invoice, draft invoice, next stage, unapproved activities, follow up client
1. [Quotations to approve](/awaiting-approval-internal-index) lists the quotations sent to you, each with its lines and fees. **Approve**, **Send back** (say what to change) or **Reject** (say why). The person who made it is notified and the quotation's change history records it. An admin sees every quotation waiting.
2. [Invoices to approve](/job-invoice-draft) lists the job invoices in draft, oldest first, with how long each has waited and the total waiting. **Review** opens the invoice to approve it (it is then posted to the accounts) or reject it.
3. [Stage follow-up](/unapproved-activities) lists the quotations whose stage is finished while the next stage still waits for the client's go-ahead, longest waiting first. The green button opens WhatsApp with a ready reminder to the client; **Approve stage** opens the quotation.

## Import trademarks from Excel or CSV
Keywords: import trademarks, upload trademarks, bulk trademarks, trademark excel, onboarding portfolio
1. Trademarks › **Import**: download the **template** (one row per mark; the Help sheet explains the columns).
2. Fill it in: client (exactly as in the system), mark, class (number or name), country, status, application and registration numbers and dates. Leave the renewal date empty to have it filled in (application date + 10 years) for filed and registered marks.
3. **Check the file**: every row is shown with ✓ ready or what is wrong (client not found, unknown class, missing dates, already in the system…). Nothing is saved yet.
4. **Import** saves the ready rows (each with a timeline entry); fix the others in the file and upload again.

## Trademark renewals and reminders
Keywords: renewal, renew trademark, renewal reminder, renewal quotation, expiry, automatic reminder, renewed
1. [Renewals](/trademark-renewals) (also the **Renewals** button on Trademarks) lists every mark due in the next 12 months: overdue, next 30 days, 31–90 days and 3–12 months, with the client, the last reminder and the renewal quotation.
2. **Create quote** makes a draft renewal quotation for the client in one click, priced from the **Renewal** job type (Job master: a job type with "Renewal" in its name). Open it to check and send for approval as usual.
3. The envelope button emails the client a reminder (needs **Store email settings**); the green button opens WhatsApp with the message ready. Both are recorded on the mark.
4. **Renewed** sets the next renewal date (10 years on by default) and the status Registered, and records it in the mark's timeline.
5. **No renewal date** at the bottom lists filed and registered marks without one: tick them and **Fill the selected** to set application date + 10 years.
6. Automatic reminders: System setup › **trademark_renewal_reminders** = yes emails clients 90, 60, 30 and 7 days before the renewal date (every morning at 9) and notifies the person who added the mark.

## Trademark documents
Keywords: trademark certificate, power of attorney, POA, filing receipt, trademark documents, upload
1. On the mark's page, **Documents › Add documents**: choose the type (certificate, POA, filing receipt …), an expiry date if it has one, and one or more files (PDF, pictures, Word or Excel, up to 20 MB each). Pictures and PDFs are compressed to save space.
2. Tick **Share with client** to show the document on the client's status page. The eye button switches sharing on or off later.

## Client status link (share progress with the client)
Keywords: client portal, client link, share status, customer link, track trademark, client page
1. On a mark's page click **Client link**. Copy the link or send it straight by WhatsApp or email. One link per client covers all their marks.
2. The client sees, without logging in: each mark and its stage, application and registration numbers, the renewal date, the progress of each job and its current step, and the documents you shared.
3. The window shows how many times the client opened it. **New link** stops the old one working; **Switch off** hides the page.
