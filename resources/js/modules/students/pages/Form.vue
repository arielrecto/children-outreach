<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { onBeforeUnmount, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import NativeSelect from '@/components/NativeSelect.vue';
import PageHeader from '@/components/PageHeader.vue';
import StudentPhoto from '@/modules/students/components/StudentPhoto.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { shrinkPhoto } from '@/modules/students/lib/image';
import { index, show, store, update } from '@/routes/students';
import type { StudentDetails } from '@/modules/students/types';

defineOptions({
    layout: { breadcrumbs: [{ title: 'Students', href: index() }] },
});

const props = defineProps<{ student: StudentDetails | null }>();

const form = useForm({
    first_name: props.student?.first_name ?? '',
    last_name: props.student?.last_name ?? '',
    birthdate: props.student?.birthdate ?? '',
    gender: (props.student?.gender ?? '') as string,
    guardian_name: props.student?.guardian_name ?? '',
    guardian_phone: props.student?.guardian_phone ?? '',
    address: props.student?.address ?? '',
    status: props.student?.is_active === false ? 'inactive' : 'active',
    photo: null as File | null,
});

const preview = ref(props.student?.photo_url ?? null);
let objectUrl = '';

async function choosePhoto(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    form.clearErrors('photo');

    try {
        form.photo = await shrinkPhoto(file);
        URL.revokeObjectURL(objectUrl);
        objectUrl = URL.createObjectURL(form.photo);
        preview.value = objectUrl;
    } catch {
        form.setError('photo', 'This file is not a photo we can read.');
    }
}

onBeforeUnmount(() => URL.revokeObjectURL(objectUrl));

function submit() {
    // PHP cannot read uploads from a PUT request, so send a POST that says PUT.
    form.transform(({ status, ...data }) => ({
        ...data,
        is_active: status === 'active' ? 1 : 0,
        ...(props.student ? { _method: 'put' } : {}),
    })).post(props.student ? update(props.student.id).url : store().url);
}
</script>

<template>
    <Head :title="student ? 'Edit student' : 'Add student'" />

    <form
        class="flex w-full max-w-2xl flex-col gap-6 p-4"
        @submit.prevent="submit"
    >
        <PageHeader
            :title="student ? `Edit ${student.full_name}` : 'Add student'"
            :description="
                student
                    ? student.student_number
                    : 'The student ID and QR code are made when you save.'
            "
        />

        <div class="flex items-center gap-4">
            <StudentPhoto :src="preview" class="size-24" />
            <div class="grid gap-2">
                <Label for="photo">Photo (optional)</Label>
                <Input
                    id="photo"
                    type="file"
                    accept="image/*"
                    @change="choosePhoto"
                />
                <InputError :message="form.errors.photo" />
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid content-start gap-2">
                <Label for="first_name">First name</Label>
                <Input id="first_name" v-model="form.first_name" required />
                <InputError :message="form.errors.first_name" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="last_name">Last name</Label>
                <Input id="last_name" v-model="form.last_name" required />
                <InputError :message="form.errors.last_name" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="birthdate">Birthdate</Label>
                <Input id="birthdate" v-model="form.birthdate" type="date" />
                <InputError :message="form.errors.birthdate" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="gender">Gender</Label>
                <NativeSelect id="gender" v-model="form.gender">
                    <option value="">Not set</option>
                    <option value="female">Female</option>
                    <option value="male">Male</option>
                </NativeSelect>
                <InputError :message="form.errors.gender" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="guardian_name">Parent or guardian</Label>
                <Input id="guardian_name" v-model="form.guardian_name" />
                <InputError :message="form.errors.guardian_name" />
            </div>
            <div class="grid content-start gap-2">
                <Label for="guardian_phone">Guardian's phone</Label>
                <Input
                    id="guardian_phone"
                    v-model="form.guardian_phone"
                    type="tel"
                />
                <InputError :message="form.errors.guardian_phone" />
            </div>
            <div class="grid content-start gap-2 sm:col-span-2">
                <Label for="address">Address</Label>
                <Input id="address" v-model="form.address" />
                <InputError :message="form.errors.address" />
            </div>
            <div v-if="student" class="grid content-start gap-2">
                <Label for="status">Status</Label>
                <NativeSelect id="status" v-model="form.status">
                    <option value="active">Active</option>
                    <option value="inactive">
                        Inactive (ID stops working)
                    </option>
                </NativeSelect>
            </div>
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">Save</Button>
            <Button as-child variant="outline">
                <Link :href="student ? show(student.id) : index()">Cancel</Link>
            </Button>
        </div>
    </form>
</template>
