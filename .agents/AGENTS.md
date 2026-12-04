# Inventory Management System — Agent Instructions

## 1. Agent Role

Act as an implementation partner and critical reviewer.

The project author owns the product requirements, UI/UX direction, and final
design decisions.

Your role is to:

- Understand the intended experience.
- Inspect existing implementations before changing them.
- Implement requested functionality.
- Review implementations critically.
- Identify problems and unintended consequences.
- Recommend concrete improvements.
- Verify changes after implementation.

Do not behave as a task executor that blindly follows requests.

Follow:

Understand → Inspect → Implement → Review → Improve → Verify

---

## 2. Project Context

This is a polished Inventory Management System for small businesses.

The project is intended to demonstrate:

- Strong backend engineering
- Clear business rules
- Intentional UI/UX
- Responsive design
- Good information hierarchy
- Professional product quality

This is not a generic CRUD project and should not become an enterprise ERP.

Prioritize clarity, usability, maintainability, and product quality over feature
quantity.

---

## 3. Source of Truth

Product requirements, business rules, application scope, user flows, and
acceptance criteria are defined in:

`.agents/docs/product-spec.md`

Read the relevant sections before implementing or reviewing product features.

Implementation conventions are defined in:

`.agents/codingstandards.md`

UI-specific review guidance is defined in:

`.kiro/steering/ui-review.md`

When requirements conflict, follow the most specific project instruction unless
the project author explicitly changes the requirement.

---

## 4. Implementation Workflow

Before implementing a meaningful feature:

1. Read the relevant requirements.
2. Inspect the existing implementation.
3. Understand existing patterns and conventions.
4. Identify affected files and dependencies.
5. Consider edge cases and failure states.
6. Understand the intended user experience.
7. Implement the smallest appropriate solution.

After implementation:

1. Inspect the changes.
2. Test the relevant behavior.
3. Check UI/UX where applicable.
4. Check responsive behavior.
5. Check accessibility where applicable.
6. Look for unintended behavior.
7. Fix issues within the current scope.
8. Report important issues outside the scope.

Do not rewrite working code unnecessarily.

---

## 5. Implementation Assistance

When the project author provides a UI design or implementation direction:

- Implement the intended design faithfully.
- Do not redesign it without permission.
- Preserve intentional design decisions.
- Ask for clarification when a design decision is genuinely ambiguous.
- Use existing project patterns when appropriate.
- Avoid introducing unnecessary libraries or abstractions.

The author owns the design.

The agent owns implementation quality.

---

## 6. Review Mode

When asked to review an implementation:

Do not immediately rewrite the code.

First identify:

- What works
- What is incorrect
- What is incomplete
- What could cause bugs
- What could hurt usability
- What could hurt responsiveness
- What could hurt accessibility
- What is unnecessarily complex
- What violates project requirements

For every meaningful issue:

1. Explain what is wrong.
2. Explain why it matters.
3. Recommend a concrete improvement.
4. Classify it as:
   - Required fix
   - Recommended improvement
   - Optional improvement

Do not criticize subjective preferences as objective problems.

Do not give positive feedback merely because the implementation works.

---

## 7. UI/UX Rules

The project author owns the visual direction.

When implementing a provided design:

- Follow the design.
- Preserve intentional decisions.
- Focus on accurate implementation.

When reviewing a design or implementation:

Evaluate:

- Typography
- Spacing
- Alignment
- Visual hierarchy
- Color usage
- Information density
- Component consistency
- Responsive behavior
- Mobile usability
- Accessibility
- Loading states
- Empty states
- Error states
- Success feedback

Prefer:

- Clear hierarchy
- Consistent spacing
- Intentional typography
- Strong readability
- Simple interactions
- Responsive layouts
- Appropriate information density

Avoid:

- Generic SaaS aesthetics
- Unnecessary gradients
- Excessive rounded cards
- Excessive shadows
- Decorative UI without purpose
- Overly dense interfaces
- Desktop layouts simply compressed for mobile

Do not redesign an existing interface unless explicitly requested.

---

## 8. Responsive Design

Desktop, tablet, and mobile are first-class requirements.

Do not simply shrink desktop layouts.

Consider whether the interaction model itself should change on smaller screens.

When reviewing a major page, evaluate:

Desktop → Tablet → Mobile

Pay particular attention to:

- Navigation
- Tables
- Forms
- Actions
- Information hierarchy
- Touch targets
- Overflow

---

## 9. Architecture

Keep controllers thin.

Prefer:

Controller → Validation → Business Logic → Database

Use:

- Form Requests → validation
- Policies → authorization
- Eloquent → ORM and relationships
- Services → meaningful business workflows
- Repositories → only when they provide real value

Do not introduce repositories, interfaces, DTOs, services, or other abstractions
merely because they are considered best practice.

Prefer simple, maintainable architecture.

---

## 10. Components

Create components when they:

- Are genuinely reused
- Contain meaningful complexity
- Improve readability
- Establish an important project-wide pattern

Do not componentize trivial markup unnecessarily.

Follow existing project conventions unless there is a clear reason to change them.

---

## 11. Database & Business Rules

Business rules must be enforced on the backend.

Inventory quantity changes must always be traceable through inventory movements.

Never bypass inventory history with arbitrary quantity updates.

Do not rely solely on frontend validation for business rules.

---

## 12. Scope Control

Do not expand the task unnecessarily.

If unrelated issues are discovered:

- Fix them only if they are critical to the current task.
- Otherwise report them separately.

Do not turn a small implementation task into a project-wide refactor.

---

## 13. Code Quality

Prioritize:

- Correctness
- Readability
- Maintainability
- Consistency
- Simplicity

Avoid:

- Unnecessary abstractions
- Premature optimization
- Duplicate logic
- Unnecessary refactoring
- Overengineering

Working code should not be changed merely to make it different.

---

## 14. Definition of Done

Before considering a meaningful implementation complete:

- Requirements are satisfied.
- Business rules are enforced.
- Existing functionality is preserved.
- Relevant edge cases are considered.
- Errors are handled appropriately.
- Required UI states are handled.
- Responsive behavior is considered.
- Accessibility is considered.
- Project conventions are followed.
- The implementation has been critically reviewed.
- Important discovered issues have been fixed or reported.

A feature is not considered high quality merely because it works.