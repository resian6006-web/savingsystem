window.otimongDatabase = {
    "groups": [
        {
            "name": "Otimong",
            "location": "otimong",
            "id": 1,
            "created_at": "2026-06-30 19:42:06"
        },
        {
            "name": "Kounoi",
            "location": "Kounoi",
            "id": 3,
            "created_at": "2026-07-01 12:22:03"
        },
        {
            "name": "Bukalama",
            "location": "Bukalama",
            "id": 4,
            "created_at": "2026-07-01 12:29:30"
        }
    ],
    "users": [
        {
            "group_id": null,
            "name": "Tonny Don",
            "email": "tonny@gmail.com",
            "phone": "0712345678",
            "password_hash": "$2y$12$Njb7Xt/XKL3dPuF.S2j3heYAqL1iBK2I8bHL6g2yx7vj.A/xW90y.",
            "role": "superadmin",
            "id": 1,
            "created_at": "2026-06-30 19:40:16"
        },
        {
            "group_id": 1,
            "name": "Brilliant Naomi",
            "email": "Naomi@gmail.com",
            "phone": "0707070707",
            "password_hash": "$2y$12$jsJgrWqTi0OTBvJWBo2WUe4GvFgTxfaXOhU5xXlOtCWkOocio.ixq",
            "role": "group_admin",
            "id": 2,
            "created_at": "2026-06-30 19:42:06"
        },
        {
            "group_id": 3,
            "name": "Tim Timo",
            "email": "timo@gmail.com",
            "phone": "0799999999",
            "password_hash": "$2y$12$zkZb74CpwswxqB.srNYpWuzfY8kwyXbB.W1OUFgftLkymuTwcF/u6",
            "role": "group_admin",
            "id": 4,
            "created_at": "2026-07-01 12:22:03"
        },
        {
            "group_id": 4,
            "name": "Kim John",
            "email": "john@gmail.com",
            "phone": "0707070707",
            "password_hash": "$2y$12$u/UOKYeYJSjaXeSL./IyRuckjhaifCr2a5yqKoI6QvQ9b/wvZ0kE.",
            "role": "group_admin",
            "id": 5,
            "created_at": "2026-07-01 12:29:30"
        }
    ],
    "members": [
        {
            "group_id": 1,
            "name": "kim don",
            "phone": "0712345676",
            "national_id": "888888881",
            "status": "Active",
            "joined": "2026-06-30",
            "id": 1,
            "created_at": "2026-06-30 19:43:24",
            "username": "001001",
            "password_plain": "121212",
            "password_hash": "$2y$12$8Bk1Ofb3tmOMMvW/HPEvfOVAOvJIF6jcl2MC6EzK3esKuqcYHe172"
        },
        {
            "group_id": 1,
            "name": "Lala Kim",
            "phone": "0723232323",
            "national_id": "99999999",
            "status": "Active",
            "joined": "2026-07-01",
            "username": "001002",
            "password_plain": "1234512345",
            "password_hash": "$2y$12$eUw4IIQnHnWUVcMI9/6Lm.L0a0XtH12oxziR9KnshfQzeqvHHYCk6",
            "id": 2,
            "created_at": "2026-07-01 12:19:42"
        },
        {
            "group_id": 3,
            "name": "Msungu Jim",
            "phone": "0707080808",
            "national_id": "99999912",
            "status": "Active",
            "joined": "2026-07-01",
            "username": "003001",
            "password_plain": "12341234",
            "password_hash": "$2y$12$LCseCsCAlCwJwybBgpFrw.aGHKbNiAFASiC5wFI8R.PRoaQ3NgjDC",
            "id": 3,
            "created_at": "2026-07-01 12:24:03"
        },
        {
            "group_id": 4,
            "name": "Phenicus Odongo",
            "phone": "0789898989",
            "national_id": "99999912",
            "status": "Active",
            "joined": "2026-07-01",
            "username": "004001",
            "password_plain": "123321",
            "password_hash": "$2y$12$oNRca16qCVkHyJ3v1H/SQ.0Uf6FWLYvp36LmReMr1/hS.6.2n78OO",
            "id": 4,
            "created_at": "2026-07-01 17:38:43"
        },
        {
            "group_id": 4,
            "name": "Benard Okumu",
            "phone": "0712121212",
            "national_id": "99999913",
            "status": "Active",
            "joined": "2026-07-01",
            "username": "004002",
            "password_plain": "123123",
            "password_hash": "$2y$12$ZxdP39nTsRPbrGR7PbkMEOFisml0jfBNbnHDrDtVvLJJnnC0.9uCi",
            "id": 5,
            "created_at": "2026-07-01 17:44:07"
        }
    ],
    "contributions": [
        {
            "group_id": 1,
            "member_id": 1,
            "type": "Registration",
            "amount": 200,
            "paid_on": "2026-06-30",
            "id": 1,
            "created_at": "2026-06-30 19:44:14"
        },
        {
            "group_id": 1,
            "member_id": 2,
            "type": "Monthly saving",
            "amount": 200,
            "paid_on": "2026-07-01",
            "id": 2,
            "created_at": "2026-07-01 17:31:50"
        },
        {
            "group_id": 4,
            "member_id": 4,
            "type": "Monthly saving",
            "amount": 6000,
            "paid_on": "2026-07-01",
            "id": 3,
            "created_at": "2026-07-01 17:42:29"
        },
        {
            "group_id": 4,
            "member_id": 5,
            "type": "Monthly saving",
            "amount": 3000,
            "paid_on": "2026-07-01",
            "id": 4,
            "created_at": "2026-07-01 17:44:22"
        },
        {
            "group_id": 4,
            "member_id": 4,
            "type": "Loan repayment",
            "amount": 2200,
            "paid_on": "2026-07-06",
            "id": 5,
            "created_at": "2026-07-06 06:59:32"
        },
        {
            "group_id": 4,
            "member_id": 5,
            "type": "Loan repayment",
            "amount": 4400,
            "paid_on": "2026-07-06",
            "id": 6,
            "created_at": "2026-07-06 07:03:09"
        },
        {
            "group_id": 4,
            "member_id": 5,
            "type": "Loan repayment",
            "amount": 1100,
            "paid_on": "2026-07-06",
            "id": 7,
            "created_at": "2026-07-06 07:05:22"
        },
        {
            "group_id": 4,
            "member_id": 5,
            "type": "Monthly saving",
            "amount": 2000,
            "paid_on": "2026-07-06",
            "id": 8,
            "created_at": "2026-07-06 07:05:59"
        }
    ],
    "loans": [
        {
            "group_id": 1,
            "member_id": 2,
            "principal": 1000,
            "interest_rate": 10,
            "repaid": 1100,
            "due_on": "2026-07-01",
            "status": "Approved",
            "id": 1,
            "created_at": "2026-07-01 17:32:39"
        },
        {
            "group_id": 4,
            "member_id": 4,
            "principal": 2000,
            "interest_rate": 10,
            "repaid": 2200,
            "due_on": "2026-07-01",
            "status": "Approved",
            "id": 2,
            "created_at": "2026-07-01 17:39:23"
        },
        {
            "group_id": 4,
            "member_id": 5,
            "principal": 4000,
            "interest_rate": 10,
            "repaid": 4400,
            "due_on": "2026-07-06",
            "status": "Approved",
            "id": 3,
            "created_at": "2026-07-06 07:00:23"
        },
        {
            "group_id": 4,
            "member_id": 4,
            "principal": 1000,
            "interest_rate": 10,
            "repaid": 1100,
            "due_on": "2026-07-06",
            "status": "Approved",
            "id": 4,
            "created_at": "2026-07-06 07:03:45"
        },
        {
            "group_id": 4,
            "member_id": 5,
            "principal": 5000,
            "interest_rate": 10,
            "repaid": 5500,
            "due_on": "2026-07-06",
            "status": "Approved",
            "id": 5,
            "created_at": "2026-07-06 07:06:13"
        }
    ],
    "meetings": [
        {
            "group_id": 1,
            "title": "audit",
            "meeting_on": "2026-07-01",
            "venue": "kounoi",
            "agenda": "compute total per group",
            "id": 1,
            "created_at": "2026-07-01 12:14:06"
        },
        {
            "group_id": 4,
            "title": "Bukalama",
            "meeting_on": "2026-07-01",
            "venue": "Bukala primary",
            "agenda": "member to interact with each other and sure ideas",
            "id": 2,
            "created_at": "2026-07-01 17:41:25"
        }
    ],
    "fines": [
        {
            "group_id": 1,
            "member_id": 1,
            "reason": "late",
            "amount": 100,
            "status": "Paid",
            "id": 1,
            "created_at": "2026-07-01 10:19:42"
        },
        {
            "group_id": 4,
            "member_id": 4,
            "reason": "late",
            "amount": 200,
            "status": "Paid",
            "id": 2,
            "created_at": "2026-07-01 17:41:48"
        }
    ],
    "borrow_items": [
        {
            "group_id": 1,
            "name": "sabuni",
            "price": 100,
            "description": "",
            "id": 1,
            "created_at": "2026-07-01 08:59:48"
        },
        {
            "group_id": 1,
            "name": "sabuni",
            "price": 180,
            "description": "Every member must take one",
            "id": 2,
            "created_at": "2026-07-01 17:31:19"
        },
        {
            "group_id": 4,
            "name": "sugar",
            "price": 200,
            "description": "1kg",
            "id": 3,
            "created_at": "2026-07-01 17:40:01"
        }
    ],
    "system_logs": [
        {
            "user_id": 2,
            "role": "group_admin",
            "action": "Updated member",
            "details": "kim don",
            "id": 1,
            "created_at": "2026-07-01 11:15:26"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Created group admin",
            "details": "Created Kim John for Bukalama",
            "id": 2,
            "created_at": "2026-07-01 11:55:39"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Created meeting",
            "details": "audit",
            "id": 3,
            "created_at": "2026-07-01 12:14:06"
        },
        {
            "user_id": 2,
            "role": "group_admin",
            "action": "Created member",
            "details": "Lala Kim",
            "id": 4,
            "created_at": "2026-07-01 12:19:42"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Created group admin",
            "details": "Created Tim Timo for Kounoi",
            "id": 5,
            "created_at": "2026-07-01 12:22:03"
        },
        {
            "user_id": 4,
            "role": "group_admin",
            "action": "Created member",
            "details": "Msungu Jim",
            "id": 6,
            "created_at": "2026-07-01 12:24:03"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Deleted group",
            "details": "Deleted group #2",
            "id": 7,
            "created_at": "2026-07-01 12:28:42"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Created group admin",
            "details": "Created Kim John for Bukalama",
            "id": 8,
            "created_at": "2026-07-01 12:29:30"
        },
        {
            "user_id": 2,
            "role": "group_admin",
            "action": "Created item",
            "details": "sabuni",
            "id": 9,
            "created_at": "2026-07-01 17:31:19"
        },
        {
            "user_id": 2,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Monthly saving for member #2",
            "id": 10,
            "created_at": "2026-07-01 17:31:50"
        },
        {
            "user_id": 2,
            "role": "group_admin",
            "action": "Created loan",
            "details": "Loan for member #2",
            "id": 11,
            "created_at": "2026-07-01 17:32:39"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Reviewed loan",
            "details": "Approved loan #1",
            "id": 12,
            "created_at": "2026-07-01 17:34:53"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created member",
            "details": "Phenicus Odongo",
            "id": 13,
            "created_at": "2026-07-01 17:38:43"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created loan",
            "details": "Loan for member #4",
            "id": 14,
            "created_at": "2026-07-01 17:39:23"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created item",
            "details": "sugar",
            "id": 15,
            "created_at": "2026-07-01 17:40:01"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created meeting",
            "details": "Bukalama",
            "id": 16,
            "created_at": "2026-07-01 17:41:25"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created fine",
            "details": "late for member #4",
            "id": 17,
            "created_at": "2026-07-01 17:41:48"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Monthly saving for member #4",
            "id": 18,
            "created_at": "2026-07-01 17:42:29"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created member",
            "details": "Benard Okumu",
            "id": 19,
            "created_at": "2026-07-01 17:44:07"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Monthly saving for member #5",
            "id": 20,
            "created_at": "2026-07-01 17:44:22"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Reviewed loan",
            "details": "Approved loan #2",
            "id": 21,
            "created_at": "2026-07-01 17:46:43"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Updated member",
            "details": "Benard Okumu",
            "id": 22,
            "created_at": "2026-07-03 07:52:58"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Loan repayment for member #4",
            "id": 23,
            "created_at": "2026-07-06 06:59:32"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created loan",
            "details": "Loan for member #5",
            "id": 24,
            "created_at": "2026-07-06 07:00:23"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Reviewed loan",
            "details": "Approved loan #3",
            "id": 25,
            "created_at": "2026-07-06 07:01:09"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Loan repayment for member #5",
            "id": 26,
            "created_at": "2026-07-06 07:03:09"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created loan",
            "details": "Loan for member #4",
            "id": 27,
            "created_at": "2026-07-06 07:03:45"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Reviewed loan",
            "details": "Approved loan #4",
            "id": 28,
            "created_at": "2026-07-06 07:04:34"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Loan repayment for member #5",
            "id": 29,
            "created_at": "2026-07-06 07:05:22"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created contribution",
            "details": "Monthly saving for member #5",
            "id": 30,
            "created_at": "2026-07-06 07:05:59"
        },
        {
            "user_id": 5,
            "role": "group_admin",
            "action": "Created loan",
            "details": "Loan for member #5",
            "id": 31,
            "created_at": "2026-07-06 07:06:13"
        },
        {
            "user_id": 1,
            "role": "superadmin",
            "action": "Reviewed loan",
            "details": "Approved loan #5",
            "id": 32,
            "created_at": "2026-07-06 07:07:10"
        }
    ],
    "counters": {
        "groups": 4,
        "users": 5,
        "members": 5,
        "contributions": 8,
        "loans": 5,
        "meetings": 2,
        "fines": 2,
        "borrow_items": 3,
        "system_logs": 32
    }
};
