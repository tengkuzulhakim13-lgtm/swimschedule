<x-styleguide.section title="Form fields" description="x-form.input, x-form.select, x-form.textarea, x-form.checkbox. Each has a label, an optional hint and an error message.">
    <div class="grid gap-5 md:grid-cols-2">
        <x-form.input name="sg_first_name" label="First name" placeholder="Enter first name" />
        <x-form.input name="sg_email" label="Email" type="email" placeholder="name@example.com"
            hint="We send your login code to this address." />
        <x-form.input name="sg_password" label="Password" type="password" placeholder="Create a password"
            hint="At least 8 characters with upper and lower case letters, a number and a symbol."
            error="The password must contain at least one symbol." />
        <x-form.input name="sg_capacity" label="Capacity" type="number" value="6" />
        <x-form.select name="sg_pool" label="Pool" placeholder="Select pool"
            :options="['a' => 'Pool A', 'b' => 'Pool B', 'c' => 'Pool C']" />
        <x-form.select name="sg_level" label="Skill level" placeholder="Select level"
            :options="['beginner' => 'Beginner', 'intermediate' => 'Intermediate']"
            error="Please choose a skill level." />
        <x-form.textarea name="sg_message" label="Message" placeholder="Write the announcement" rows="3"
            hint="Shown to the chosen audience." class="md:col-span-2" />
    </div>

    <div class="mt-6 space-y-3">
        <x-form.checkbox name="sg_notify" label="Notify members about this session" checked />
        <x-form.checkbox name="sg_terms" label="I agree to the club rules" error="You must agree to the club rules." />
    </div>
</x-styleguide.section>
