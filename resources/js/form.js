import FieldConditions from '../../vendor/statamic/cms/resources/js/frontend/components/FieldConditions.js'

Alpine.data('form', () => ({
    fields: {},
    sections: {},

    processForm() {
        this.fields = this.processFields(this.$wire.fields)
        this.sections = this.processSections(this.fields)

        this.syncSectionStepVisibility()
    },

    processFields(fields) {
        const entries = Object.entries(fields)

        const values = Object.fromEntries(entries.map(([handle, field]) => [handle, field.value]))

        const processed = {}

        this.$wire.submittableFields = Object.fromEntries(entries.map(([handle, field]) => [handle, this.processField({
            conditions: field.properties.conditions,
            hidden: field.properties.hidden,
            always_save: field.properties.always_save,
            fields: field.properties.fields,
            sectionNumber: field.sectionNumber,
        }, handle, values, processed)]))

        return processed
    },

    processField(field, path, values, processed) {
        const passesConditions = new FieldConditions().showField(field.conditions, values, path)
        const submittable = field.always_save || passesConditions

        processed[path] = {
            visible: passesConditions && !field.hidden,
            submittable,
            sectionNumber: field.sectionNumber ?? null,
        }

        if (!field.fields) {
            return submittable
        }

        const children = Object.fromEntries(field.fields.map((child) => [
            child.handle,
            this.processField(child, `${path}.${child.handle}`, values, processed),
        ]))

        const hasVisibleChildren = field.fields.some((child) => processed[`${path}.${child.handle}`].visible)

        // Avoid showing an empty group when none of its fields are visible.
        processed[path].visible = processed[path].visible && hasVisibleChildren

        return submittable ? children : false
    },

    processSections(fields) {
        return Object.values(fields).reduce((sections, { sectionNumber, visible }) => {
            if (sectionNumber !== null) {
                sections[sectionNumber] = Boolean(sections[sectionNumber] || visible)
            }

            return sections
        }, {})
    },

    syncSectionStepVisibility() {
        // Alpine determines step visibility only for section-based wizards.
        if (this.$wire.type !== 'wizard' || this.$wire.usesFormPages) {
            return
        }

        // Refresh only when step visibility changes so Livewire can update the wizard
        // controls and clear validation errors for hidden steps.
        if (JSON.stringify(this.sections) !== JSON.stringify(this.$wire.sectionStepVisibility)) {
            this.$wire.sectionStepVisibility = this.sections
            this.$wire.$refresh()
        }
    },

    showField(field) {
        return this.fields[field].visible
    },

    showSection(sectionNumber) {
        return this.sections[sectionNumber] ?? false
    },

    showStep(stepNumber) {
        // The view already renders only pages on the active Forms Pro path.
        return this.$wire.usesFormPages || this.showSection(stepNumber)
    },
}))
