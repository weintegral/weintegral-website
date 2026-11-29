# WeIntegral Website

The public marketing site for WeIntegral, an IT services and staffing firm, plus a handful of reference directories used by the staffing team.

## Language

**Client**:
A company WeIntegral has delivered IT services to.
_Avoid_: Customer, Client List entry

**Client List entry**:
A company in the staffing team's reference directory, listed with a link to its careers page so recruiters can track openings there. Not necessarily a **Client**.
_Avoid_: Client

**User**:
A person with an account on the site. A User may hold any number of **Roles**, including none, and moves through the **Account lifecycle**.
_Avoid_: Member, Account (when you mean the person)

**Role**:
A named bundle of **Permissions** that a **Platform Admin** defines and assigns to **Users**. None exist until an admin creates them.

**Permission**:
A named ability on the site, such as editing payroll records. A **Platform Admin** creates Permissions and grants them to **Roles**.

**Platform Admin**:
A **User** who manages the whole platform: approves **Signups** and creates and assigns **Roles** and **Permissions**. Holds every Permission implicitly. Not a **Role**. Only another Platform Admin can make someone one.
_Avoid_: Admin, Superuser

**Consultant**:
A person who works with WeIntegral but is not on WeIntegral's payroll. A business category, not necessarily a **Role**.
_Avoid_: Contractor, Vendor

**Employee**:
A person on WeIntegral's payroll. A business category, not necessarily a **Role**.
_Avoid_: Staff, W-2

**Signup**:
A person's request for an account. It grants nothing until a **Platform Admin** approves it. Roles are assigned by the admin, never requested.
_Avoid_: Registration (when you mean the approved account)

**Account lifecycle**:
The states a **User** passes through: **Pending** (email verified, awaiting a **Platform Admin**), **Approved**, **Rejected**, and **Deactivated** (previously Approved, access withdrawn). Only Approved users can reach anything gated.

**Vendor**:
A company that pays WeIntegral for a **Consultant**'s work. Not necessarily a **Client**.
_Avoid_: Client (when you mean the payer of a Consultant's work)

**Workbook**:
The ledger of what **Vendors** pay WeIntegral for **Consultants**' work, and how each payment splits between WeIntegral and the Consultant.

**Workbook entry**:
One row of the **Workbook**: one **Consultant**'s work for one **Vendor** over one period (start date to end date), with the **Vendor amount**, the **Margin rate** applied, and the resulting **Margin** and **Consultant payout**.

**Vendor amount**:
What the **Vendor** pays WeIntegral for one **Workbook entry**. Always equals **Margin** plus **Consultant payout**.

**Margin rate**:
The percentage of a **Vendor amount** WeIntegral keeps. A **Platform Admin** sets the default (20% to start); each **Workbook entry** keeps the rate it was created with unless a Platform Admin changes that entry.
_Avoid_: Commission, cut

**Margin**:
WeIntegral's share of a **Vendor amount**: the Vendor amount times the **Margin rate**. This is WeIntegral's revenue from the Workbook.
_Avoid_: Profit, revenue share

**Consultant payout**:
What WeIntegral owes the **Consultant** for one **Workbook entry**: the **Vendor amount** minus the **Margin**.
_Avoid_: Salary, wage

**Visitor request**:
A message someone sends through the site's contact form. It moves through Active, In progress, Resolved and Archived.
_Avoid_: Form request, lead

**Page view**:
One visit to a public page of the site by a person, not a bot. Signed-in pages are not counted.
_Avoid_: Web request, hit
