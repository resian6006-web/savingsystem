const storeKey = "otimongSavingsData";

const seedData = {
  members: [
    { id: "m1", name: "Achieng Odhiambo", phone: "0712 440 118", role: "Chairperson", status: "Active", joined: "2025-02-08" },
    { id: "m2", name: "Peter Okello", phone: "0721 914 332", role: "Treasurer", status: "Active", joined: "2025-02-08" },
    { id: "m3", name: "Grace Atieno", phone: "0798 503 211", role: "Secretary", status: "Active", joined: "2025-03-12" },
    { id: "m4", name: "Brian Ouma", phone: "0704 662 900", role: "Member", status: "Pending", joined: "2026-01-17" },
    { id: "m5", name: "Mary Akinyi", phone: "0733 118 505", role: "Member", status: "Active", joined: "2025-05-04" }
  ],
  contributions: [
    { id: "c1", memberId: "m1", type: "Monthly saving", amount: 6500, date: "2026-02-05" },
    { id: "c2", memberId: "m2", type: "Monthly saving", amount: 6500, date: "2026-02-05" },
    { id: "c3", memberId: "m3", type: "Monthly saving", amount: 6500, date: "2026-03-05" },
    { id: "c4", memberId: "m5", type: "Welfare", amount: 2500, date: "2026-03-20" },
    { id: "c5", memberId: "m1", type: "Monthly saving", amount: 8000, date: "2026-04-05" },
    { id: "c6", memberId: "m2", type: "Loan repayment", amount: 4000, date: "2026-04-18" },
    { id: "c7", memberId: "m5", type: "Monthly saving", amount: 7000, date: "2026-05-05" },
    { id: "c8", memberId: "m3", type: "Monthly saving", amount: 7500, date: "2026-06-05" }
  ],
  loans: [
    { id: "l1", memberId: "m2", principal: 30000, interest: 10, repaid: 12000, due: "2026-08-15" },
    { id: "l2", memberId: "m5", principal: 18000, interest: 8, repaid: 6000, due: "2026-07-20" }
  ],
  meetings: [
    { id: "mt1", title: "Monthly savings review", date: "2026-07-05", venue: "Otimong Hall", agenda: "Collections, loan requests, welfare update" },
    { id: "mt2", title: "Annual plan session", date: "2026-08-02", venue: "Treasurer office", agenda: "Budget, investment targets, elections calendar" }
  ],
  fines: [
    { id: "f1", memberId: "m4", reason: "Late contribution", amount: 500, status: "Unpaid" },
    { id: "f2", memberId: "m3", reason: "Missed meeting", amount: 300, status: "Paid" }
  ]
};

let data = loadData();

const money = new Intl.NumberFormat("en-KE", {
  style: "currency",
  currency: "KES",
  maximumFractionDigits: 0
});

function loadData() {
  const saved = localStorage.getItem(storeKey);
  return saved ? JSON.parse(saved) : structuredClone(seedData);
}

function saveData() {
  localStorage.setItem(storeKey, JSON.stringify(data));
}

function id(prefix) {
  return `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`;
}

function memberName(memberId) {
  return data.members.find((member) => member.id === memberId)?.name || "Unknown member";
}

function loanTotal(loan) {
  return loan.principal + loan.principal * (loan.interest / 100);
}

function loanBalance(loan) {
  return Math.max(loanTotal(loan) - loan.repaid, 0);
}

function memberBalance(memberId) {
  const savings = data.contributions
    .filter((item) => item.memberId === memberId)
    .reduce((sum, item) => sum + item.amount, 0);
  const unpaidFines = data.fines
    .filter((fine) => fine.memberId === memberId && fine.status === "Unpaid")
    .reduce((sum, fine) => sum + fine.amount, 0);
  return savings - unpaidFines;
}

function totals() {
  const savings = data.contributions.reduce((sum, item) => sum + item.amount, 0);
  const activeLoanBalance = data.loans.reduce((sum, loan) => sum + loanBalance(loan), 0);
  const unpaidFines = data.fines
    .filter((fine) => fine.status === "Unpaid")
    .reduce((sum, fine) => sum + fine.amount, 0);
  return {
    savings,
    activeLoanBalance,
    unpaidFines,
    cash: savings + unpaidFines - activeLoanBalance,
    activeMembers: data.members.filter((member) => member.status === "Active").length
  };
}

function statusClass(value) {
  if (["Pending", "Unpaid", "Due soon"].includes(value)) return "warn";
  if (["Paused", "Overdue"].includes(value)) return "risk";
  return "";
}

function loanStatus(loan) {
  if (loanBalance(loan) === 0) return "Cleared";
  const today = new Date();
  const due = new Date(`${loan.due}T00:00:00`);
  const days = Math.ceil((due - today) / 86400000);
  if (days < 0) return "Overdue";
  if (days <= 21) return "Due soon";
  return "Active";
}

function render() {
  renderDashboard();
  renderMembers();
  renderContributions();
  renderLoans();
  renderMeetings();
  renderReports();
  hydrateMemberSelects();
}

function renderDashboard() {
  const total = totals();
  document.querySelector("#totalSavings").textContent = money.format(total.savings);
  document.querySelector("#loanPortfolio").textContent = money.format(total.activeLoanBalance);
  document.querySelector("#cashAvailable").textContent = money.format(total.cash);
  document.querySelector("#memberCount").textContent = data.members.length;
  document.querySelector("#savingsDelta").textContent = `${data.contributions.length} payments recorded`;
  document.querySelector("#loanDelta").textContent = `${data.loans.filter((loan) => loanBalance(loan) > 0).length} active loans`;
  document.querySelector("#memberDelta").textContent = `${total.activeMembers} active`;

  const monthly = data.contributions.reduce((map, item) => {
    const label = new Date(`${item.date}T00:00:00`).toLocaleString("en-KE", { month: "short" });
    map[label] = (map[label] || 0) + item.amount;
    return map;
  }, {});
  const max = Math.max(...Object.values(monthly), 1);
  document.querySelector("#collectionBars").innerHTML = Object.entries(monthly)
    .slice(-6)
    .map(([label, amount]) => `
      <div class="bar-row">
        <span>${label}</span>
        <div class="bar-track"><div class="bar-fill" style="width:${(amount / max) * 100}%"></div></div>
        <strong>${money.format(amount)}</strong>
      </div>
    `)
    .join("");

  const activity = [
    ...data.contributions.map((item) => ({ date: item.date, title: `${memberName(item.memberId)} paid ${money.format(item.amount)}`, meta: item.type })),
    ...data.loans.map((loan) => ({ date: loan.due, title: `${memberName(loan.memberId)} loan balance ${money.format(loanBalance(loan))}`, meta: `Due ${formatDate(loan.due)}` })),
    ...data.fines.map((fine) => ({ date: "2026-06-30", title: `${memberName(fine.memberId)} fine ${money.format(fine.amount)}`, meta: fine.reason }))
  ].sort((a, b) => b.date.localeCompare(a.date)).slice(0, 7);

  document.querySelector("#activityList").innerHTML = activity.map((item) => `
    <div class="activity-item">
      <strong>${item.title}</strong>
      <span>${item.meta}</span>
    </div>
  `).join("");
}

function renderMembers() {
  const search = document.querySelector("#memberSearch").value.toLowerCase();
  const filter = document.querySelector("#memberFilter").value;
  const rows = data.members
    .filter((member) => filter === "all" || member.status === filter)
    .filter((member) => `${member.name} ${member.phone} ${member.role}`.toLowerCase().includes(search))
    .map((member) => `
      <tr>
        <td><strong>${member.name}</strong></td>
        <td>${member.phone}</td>
        <td>${member.role}</td>
        <td><span class="status ${statusClass(member.status)}">${member.status}</span></td>
        <td>${formatDate(member.joined)}</td>
        <td>${money.format(memberBalance(member.id))}</td>
      </tr>
    `);
  document.querySelector("#membersTable").innerHTML = rows.join("");
}

function renderContributions() {
  document.querySelector("#contributionsTable").innerHTML = data.contributions
    .slice()
    .sort((a, b) => b.date.localeCompare(a.date))
    .map((item) => `
      <tr>
        <td>${formatDate(item.date)}</td>
        <td>${memberName(item.memberId)}</td>
        <td>${item.type}</td>
        <td>${money.format(item.amount)}</td>
      </tr>
    `)
    .join("");

  document.querySelector("#balanceList").innerHTML = data.members.map((member) => `
    <div class="balance-item">
      <strong>${member.name}</strong>
      <span>${member.role} · ${money.format(memberBalance(member.id))}</span>
    </div>
  `).join("");
}

function renderLoans() {
  document.querySelector("#loansTable").innerHTML = data.loans.map((loan) => {
    const status = loanStatus(loan);
    return `
      <tr>
        <td><strong>${memberName(loan.memberId)}</strong></td>
        <td>${money.format(loan.principal)}</td>
        <td>${loan.interest}%</td>
        <td>${money.format(loan.repaid)}</td>
        <td>${money.format(loanBalance(loan))}</td>
        <td>${formatDate(loan.due)}</td>
        <td><span class="status ${statusClass(status)}">${status}</span></td>
      </tr>
    `;
  }).join("");
}

function renderMeetings() {
  document.querySelector("#meetingList").innerHTML = data.meetings
    .slice()
    .sort((a, b) => a.date.localeCompare(b.date))
    .map((meeting) => `
      <div class="timeline-item">
        <strong>${meeting.title}</strong>
        <span>${formatDate(meeting.date)} · ${meeting.venue}</span>
        <span>${meeting.agenda}</span>
      </div>
    `)
    .join("");

  document.querySelector("#finesTable").innerHTML = data.fines.map((fine) => `
    <tr>
      <td>${memberName(fine.memberId)}</td>
      <td>${fine.reason}</td>
      <td>${money.format(fine.amount)}</td>
      <td><span class="status ${statusClass(fine.status)}">${fine.status}</span></td>
    </tr>
  `).join("");
}

function renderReports() {
  const total = totals();
  const expectedInterest = data.loans.reduce((sum, loan) => sum + loan.principal * (loan.interest / 100), 0);
  const paidFines = data.fines.filter((fine) => fine.status === "Paid").reduce((sum, fine) => sum + fine.amount, 0);
  const reportItems = [
    ["Savings received", money.format(total.savings), `${data.contributions.length} contribution entries`],
    ["Loan balance", money.format(total.activeLoanBalance), `${data.loans.length} loans issued`],
    ["Projected interest", money.format(expectedInterest), "Based on issued loans"],
    ["Unpaid fines", money.format(total.unpaidFines), "Outstanding penalties"],
    ["Paid fines", money.format(paidFines), "Penalty income received"],
    ["Available cash", money.format(total.cash), "Savings plus unpaid fines less loans"]
  ];

  document.querySelector("#reportGrid").innerHTML = reportItems.map(([label, value, note]) => `
    <article class="report-item">
      <span>${label}</span>
      <strong>${value}</strong>
      <small>${note}</small>
    </article>
  `).join("");
}

function formatDate(value) {
  return new Date(`${value}T00:00:00`).toLocaleDateString("en-KE", {
    year: "numeric",
    month: "short",
    day: "numeric"
  });
}

function hydrateMemberSelects() {
  const options = data.members
    .map((member) => `<option value="${member.id}">${member.name}</option>`)
    .join("");
  document.querySelectorAll('select[name="memberId"]').forEach((select) => {
    const previous = select.value;
    select.innerHTML = options;
    select.value = previous || data.members[0]?.id || "";
  });
}

function openTab(tabId) {
  document.querySelectorAll(".nav-tabs button").forEach((button) => {
    button.classList.toggle("active", button.dataset.tab === tabId);
  });
  document.querySelectorAll(".tab-panel").forEach((panel) => {
    panel.classList.toggle("active", panel.id === tabId);
  });
}

function openModal(id) {
  const dialog = document.querySelector(`#${id}`);
  dialog.querySelectorAll('input[type="date"]').forEach((input) => {
    if (!input.value) input.valueAsDate = new Date();
  });
  dialog.showModal();
}

function formObject(form) {
  return Object.fromEntries(new FormData(form).entries());
}

document.querySelectorAll(".nav-tabs button").forEach((button) => {
  button.addEventListener("click", () => openTab(button.dataset.tab));
});

document.querySelectorAll("[data-open-tab]").forEach((button) => {
  button.addEventListener("click", () => openTab(button.dataset.openTab));
});

document.querySelectorAll("[data-modal]").forEach((button) => {
  button.addEventListener("click", () => openModal(button.dataset.modal));
});

document.querySelectorAll(".close-modal").forEach((button) => {
  button.addEventListener("click", () => button.closest("dialog").close());
});

document.querySelectorAll(".modal-form").forEach((form) => {
  form.addEventListener("submit", () => {
    const values = formObject(form);
    if (form.dataset.form === "member") {
      data.members.push({ id: id("m"), ...values });
    }
    if (form.dataset.form === "contribution") {
      data.contributions.push({ id: id("c"), ...values, amount: Number(values.amount) });
    }
    if (form.dataset.form === "loan") {
      data.loans.push({
        id: id("l"),
        memberId: values.memberId,
        principal: Number(values.principal),
        interest: Number(values.interest),
        repaid: Number(values.repaid),
        due: values.due
      });
    }
    if (form.dataset.form === "meeting") {
      data.meetings.push({ id: id("mt"), ...values });
    }
    if (form.dataset.form === "fine") {
      data.fines.push({ id: id("f"), ...values, amount: Number(values.amount) });
    }
    saveData();
    form.reset();
    render();
  });
});

document.querySelector("#memberSearch").addEventListener("input", renderMembers);
document.querySelector("#memberFilter").addEventListener("change", renderMembers);
document.querySelector("#printBtn").addEventListener("click", () => window.print());
document.querySelector("#quickAddBtn").addEventListener("click", () => openModal("contributionModal"));
document.querySelector("#clearSampleBtn").addEventListener("click", () => {
  localStorage.removeItem(storeKey);
  data = structuredClone(seedData);
  render();
});

document.querySelector("#backupBtn").addEventListener("click", () => {
  const blob = new Blob([JSON.stringify(data, null, 2)], { type: "application/json" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = `otimong-savings-backup-${new Date().toISOString().slice(0, 10)}.json`;
  link.click();
  URL.revokeObjectURL(url);
});

document.querySelector("#cycleLabel").textContent = new Date().toLocaleString("en-KE", {
  month: "long",
  year: "numeric"
});

render();
