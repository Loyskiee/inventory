# Coding Standards and Architecture Guide

## 1. General Principles

Prioritize:

- Correctness
- Readability
- Maintainability
- Simplicity
- Consistency with existing project conventions

Prefer the simplest solution that correctly solves the problem.

Do not introduce abstractions, patterns, or layers without a clear reason.

Do not rewrite working code unnecessarily.

---

## 2. Layered Architecture

### **Repositories (`app/Repositories`)**
- Use for **Database Interactions**.
- **Organization**: Separate by folder based on implementation (e.g, `Products/`, `Inventory/`).
- Example: `app/Repositories/TaskRepository.php` implementing `app/Repositories/TaskRepositoryInterface`.

### **Request Forms (`app/Http/Requests`)**
- Use for **Input Validations** and authorization of the request itself.
- Never put validation logic inside controllers.

### **Enums (`app/Enums`)**
- Use for any **Statuses, Types, or Fixed Constants**.
- Avoid hardcoded strings or integers for status checks.
- Example `TaskStatus::PENDING`.

### **Policies (`app/Policies`)**
- Use for **Authorization logic** (e.g, `can-update-task`).
- Encapsulate who can perform which action to a model.


## 3. Implementation Rules
1. **Interacting with Database**: Always use Repositories. No Eloquent calls are allowed in Controllers or Services.
2. **Input Handling**: Always use Request Forms.
3. **State Management**: Always use Enums.

---

## 4. Vue Code

Keep Vue components:

- Focused.
- Readable.
- Consistent with existing project patterns.

Use:

- Props for parent-to-child data.
- Emits for child-to-parent communication.
- `v-model` where appropriate.
- `computed` for derived state.
- `ref` for reactive state where appropriate.

Do not create unnecessary composables.

Do not componentize trivial markup solely for abstraction.

---

The goal is clean and maintainable code, not the most complex architecture.