---
Description: Process flow for project management with ProjectPlanner-[version].md
Auto_execution_mode: 2
---

# Description: Manage the complete development lifecycle of a project using a ProjectPlanner-[version].md file, from planning to implementation and optimization. Use versioning to maintain change control in each iteration.

## Step 1: Verify the existence of ProjectPlanner-[version].md

Run the following command:

```bash
test -f ProjectPlanner-[version].md && echo "File exists" || echo "File does not exist"
```

- If **it does not exist**, continue to Step 2.
- If **it exists**, continue to Step 3.

## Step 2: Create initial ProjectPlanner-[version].md

Create the file with the following basic structure:

```markdown
# Project Planner

## Project Information

- **Creation Date**: [current date]
- **Last Update**: [current date]

## Project Context

[To be completed after analyzing README and architecture]

## Pending Tasks

[Pending definition]

## Completed Tasks
```

Then continue to Step 3.

## Step 3: Analyze project context

1. Read the **README.md** file (if it exists)
2. Analyze the project's **directory structure**
3. Identify the **technologies and frameworks** used
4. Review relevant **configuration files** (package.json, composer.json, pom.xml, etc.)

Update the "Project Context" section in ProjectPlanner-[version].md with:

- Project overview
- Technology stack
- Identified architecture
- Detected design patterns

## Step 4: Check for pending tasks

Read ProjectPlanner-[version].md and check if the "Pending Tasks" section contains content.

- If **there are pending tasks**, continue to Step 6.

- If **there are no tasks**, continue to Step 5.

## Step 5: Request task definition

Question:

> No pending tasks were found. Please define the tasks and steps to be performed in the project:

Wait for the user's response and add the tasks to ProjectPlanner-[version].md under "To Do" using the following format:

```markdown
## To Do

### [ID-TASK-001] Task Name

**Description**: [detailed description]
**Steps**:

1. [Step 1]
2. [Step 2]
3. [Step 3]
   **Status**: Pending
```

## Step 6: Confirm Start of Development

Question:

> Do you want to start developing the tasks step by step? (yes/no)

- If **yes**, continue to Step 7.
- If **no**, end the workflow.

## Step 7: Select Task to Develop

Display the list of to do and ask:

> Which task do you want to develop? Enter the ID or number:

Once selected, update the task status to "In Progress" in ProjectPlanner-[version].md.

## Step 8: Develop Task Step by Step (Iterative)

For each step of the selected task, start an iterative cycle:

### 8.1: Step Implementation

1. Display the current step.
2. Implement the necessary code following:

- SOLID principles

- Clean and well-documented code

- Object-oriented programming

- Appropriate design patterns

- Explanatory comments

### 8.2: Functional Verification

Run tests and validations:

- Verify that the code works correctly
- Verify main use cases
- Identify potential errors or edge cases

Question:

> Is the functionality of step [N] working correctly? (Yes/No)

- If **no**, display the detected problems and return to Step 8.1 to correct them.

- If **yes**, continue to Step 8.3.

### 8.3: Step Refactoring

Perform immediate analysis and refactoring:

1. **Code Analysis**:

- Identify code smells

- Detect code duplication

- Verify SOLID compliance

- Review cyclomatic complexity

- Evaluate naming conventions

2. **Refactoring**:

- Apply design patterns if necessary

- Extract methods/classes according to responsibilities

- Eliminate duplicate code

- Improve readability and maintainability

Display the refactoring changes made.

Question:

> Is the code in step [N] sufficiently refactored? (Yes/No)

- If **no**, request feedback on what to improve and return to Step 8.3.

- If **yes**, continue to Step 8.4.

### 8.4: Step Optimization

Perform performance and quality optimizations:

1. **Performance Optimizations**:

- Analyze algorithmic complexity

- Optimize expensive queries/operations

- Implement caching if necessary

- Reduce unnecessary calls

2. **Code Optimizations**:

- Improve code efficiency

- Update and improve comments

- Verify error handling

- Ensure proper validations

Display the optimizations performed with metrics (if applicable):

- Runtime improvement
- Complexity reduction
- Readability improvements

Question:

> Is the code from step [N] optimized and ready? (yes/no)

- If **no**, ask what Optimize aspects and return to Step 8.4.

- If **yes**, continue to Step 8.5.

### 8.5: Step Documentation

Document the completed step in ProjectPlanner-[version].md:

```markdown
#### Step [N]: [Step Name]

- **Status**: ✅ Completed
- **Iterations**: [number of iterations performed]
- **Refactorings**: [list of refactorings]
- **Optimizations**: [list of optimizations]
- **Notes**: [important observations]
```

### 8.6: Continue to Next Step

Question:

> Step [N] completed, refactored, and optimized. Continue to the next step? (yes/no)

- If **yes**, return to Step 8.1 for the next step.

- If **no**, save the current progress and end the flow.

## Step 9: Final Task Validation

Once ALL task steps are completed:

### 9.1: Comprehensive Review

Perform a complete review of all functionality:

1. **Integration Testing**:

- Verify that all steps work together

- Validate the complete functionality flow

- Check integration with the rest of the system

2. **Global Code Review**:

- Consistency in code style

- Coherence between different steps

- Verification of SOLID principles throughout the task

3. **Requirements Validation**:

- Confirm that all objectives were met

- Verify that the solution is scalable

- Ensure it is properly documented

Question:

> Is the complete functionality working, refactored, and optimized correctly? (Yes/No)

- If **no**, identify what needs improvement and return to the corresponding step (8.1, 8.3, or 8.4).

- If **yes**, continue to Step 9.2.

### 9.2: Mark Task as Completed

Update ProjectPlanner-[version].md:

1. Change the task status to "✅ Completed"
2. Move the task from "To Do" to "Completed Tasks"
3. Add completion information

```markdown
## Completed Tasks

### [ID-TASK-001] Task Name

**Status**: ✅ Completed
**Completion Date**: [date]
**Total Iterations**: [number]
**Description**: [description]
**Steps Completed**: [list of steps]
**Refactorings Applied**: [summary]
**Optimizations Applied**: [summary]
```

## Step 10: Check Remaining Tasks

Question:

> Are there any remaining tasks to be developed? (checking ProjectPlanner-[version].md)

- If **tasks remain**, ask:

> Do you want to continue with another task? (Yes/No)

- If **yes**, return to Step 7.

- If **no**, continue to Step 11.
- If **there are no tasks remaining**, continue to Step 11.

## Step 11: Completion and Summary

Generate a summary of the work performed:

```markdown
## Session Summary

- **Date**: [current date]
- **Tasks completed**: [number]
- **Tasks pending**: [number]
- **Total iterations**: [number of iterations for all tasks]

### Tasks completed in this session:

- [TASK-ID-XXX] Task Name

- Steps: [number]

- Iterations: [number]

- Refactorings: [number]

- Optimizations: [number]
```

Add this summary to ProjectPlanner-[version].md and ask:

> Do you want to commit the changes? Completed? (yes/no)

- If **yes**, integrate with the Git workflow.

- If **no**, end the workflow.

---

## Additional Notes

- **Iterative Development**: Each step is developed, tested, refactored, and optimized before proceeding.

- **Quality First**: No progress is made until the code meets all standards.

- **Continuous Updates**: The ProjectPlanner-[version].md file is updated in real time.

- **Backup**: It is recommended to version the ProjectPlanner-[version].md file using Git.

- **Format**: Always maintain the Markdown structure for readability.

- **Best Practices**: All generated code must follow clean development standards, SOLID principles, and design patterns.

- **Traceability**: Each iteration is documented for future reference.
