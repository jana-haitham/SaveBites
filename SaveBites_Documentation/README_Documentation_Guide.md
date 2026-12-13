
# SaveBites – Documentation Package Guide

Welcome! This folder contains everything your team needs to understand, present, and defend the SaveBites project.

---

## 📂 What Is in This Folder

| File | What it is | Who reads it first |
|---|---|---|
| `README_Documentation_Guide.md` | This file — start here | Everyone |
| `SaveBites_Complete_Project_Documentation.md` | Full 22-chapter technical documentation | Everyone |
| `SaveBites_Defense_QA.md` | 52 Q&A pairs for professor questions | Everyone before the defense |
| `SaveBites_Technical_Guide.md` | File-by-file code explanation + execution flows | Technical team members |
| `SaveBites_Presentation_Speaker_Notes.md` | Spoken script for every slide | The presenter |
| `SaveBites_Project_Presentation.html` | The actual presentation (open in browser) | The presenter |
| `SaveBites_Screenshot_Checklist.md` | What screenshots to take and how | The person doing the demo |

---

## 📖 Reading Order

### If you are completely new to the project:
1. Read **Chapter 1–4** of `SaveBites_Complete_Project_Documentation.md` (Introduction, Problem, Solution, Roles)
2. Read **Chapter 5** (System Workflow — this explains everything step by step)
3. Read **Chapter 10** (Database — extremely important)
4. Read **SaveBites_Defense_QA.md** Category A and B

### If you are preparing for the defense:
1. Read the entire `SaveBites_Defense_QA.md`
2. Review `SaveBites_Presentation_Speaker_Notes.md`
3. Take screenshots using `SaveBites_Screenshot_Checklist.md`
4. Practice the presentation using `SaveBites_Project_Presentation.html`

### If you are explaining the code:
1. Read `SaveBites_Technical_Guide.md` from top to bottom
2. Focus on the "Important Execution Flows" section at the end
3. Open the actual PHP files side-by-side with the guide

---

## 🎯 Presentation Instructions

**To view the presentation:**
1. Open `SaveBites_Project_Presentation.html` in Google Chrome or Firefox.
2. Press `F11` for full-screen mode.
3. Scroll through slides.
4. To export to PDF: Press `Ctrl+P`, select "Save as PDF," choose "More settings → Background graphics ON."

**Before the presentation:**
1. Make sure XAMPP is running (Apache + MySQL started in the Control Panel).
2. Open `http://localhost/SaveBites/public/` in a browser tab.
3. Have a customer account, a restaurant account, and the admin account logged in in separate browser windows/tabs.
4. Have at least one food offer published and one test order placed.
5. Take screenshots using the Screenshot Checklist if you have not already.

---

## ✅ Key Facts to Know Before the Defense

| Fact | Detail |
|---|---|
| Unit test result | 22 / 22 PASS (run yourself: `C:\xampp\php\php.exe tests\run_unit_tests.php`) |
| Integration tests | Defined in `tests/MANUAL_TEST_CASES.md` — NOT yet executed on XAMPP |
| Online payment | Code complete, NOT live-tested (Paymob credentials required) |
| Reviews | Database table exists, no customer-facing UI |
| Database | `savebites_db` on MySQL, 8 tables |
| Password hashing | bcrypt via `password_hash($pw, PASSWORD_DEFAULT)` |
| SQL injection prevention | PDO prepared statements throughout |
| CSRF | Three separate tokens: auth, cart, offer |
| Soft delete | `food_items.deleted_at` timestamp |
| Race condition prevention | `SELECT … FOR UPDATE` at checkout |

---

## ❓ Most Likely Professor Questions (Quick Answers)

| Question | One-line answer |
|---|---|
| Why PHP? | Integrated with XAMPP, no build tools, PDO support, easy for the team |
| How are passwords stored? | bcrypt hash, never plain text |
| What is CSRF? | Token in form + session, `hash_equals()` to compare |
| How do you prevent SQL injection? | PDO prepared statements — data never concatenated into SQL |
| Why one order per restaurant? | Each restaurant manages their own orders independently |
| Does online payment work? | UI works, backend code complete, Paymob credentials not configured |
| How many unit tests pass? | 22 of 22 |
| What is a database transaction? | All-or-nothing group of SQL statements; rolls back on failure |
| What is `FOR UPDATE`? | Row lock preventing two customers from buying the last item simultaneously |

---

## 🗂️ Project Structure Summary

```
config/           → Shared PHP logic (auth, cart, offers, payment)
database/         → SQL migration files
Diagrams/         → PDF diagrams (SRS, class diagram, etc.)
public/           → Web root (everything the browser accesses)
  ├── index.php   → Homepage
  ├── login.php   → Login for all roles
  ├── register.php → Registration
  ├── customer/   → Customer portal
  ├── restaurant/ → Restaurant portal
  └── admin/      → Admin panel
tests/            → All test files and evidence
SaveBites_Documentation/ → This folder
```

---

## 🚀 How to Run the Project (Quick Start)

1. Install XAMPP → Start Apache + MySQL.
2. Copy `SaveBites` folder to `C:\xampp\htdocs\`.
3. Create database `savebites_db` in phpMyAdmin.
4. Import the SQL migration files from `database/`.
5. Open `http://localhost/SaveBites/public/`.
6. Register accounts and test each role.

Full installation guide: **Chapter 19** of `SaveBites_Complete_Project_Documentation.md`

---

*All documentation in this folder was generated from actual project code inspection.*  
*No functionality was invented or assumed. All test results reflect real execution.*
