<template>
    <LoadingComponent :props="loading" />
    <section class="pt-8 pb-16">
        <div class="container max-w-[360px] py-6 p-4 mb-6 sm:px-6 shadow-xs rounded-2xl bg-white">
            <h2 class="capitalize mb-6 text-center text-[22px] font-semibold leading-[34px] text-heading">
                {{ $t('label.welcome_back') }}
            </h2>
            <div v-if="errors.validation"
                class="bg-red-100 border border-red-400 text-red-700 px-3 py-3 mb-5 rounded relative flex items-start gap-2"
                role="alert">
                <span class="block sm:inline text-sm flex-auto">{{ errors.validation }}</span>
                <button type="button" @click="close" class="leading-none">
                    <i class="lab lab-close-circle-line"></i>
                </button>
            </div>
            <div v-if="restaurantPortalMode" class="grid grid-cols-2 gap-2 p-1 mb-5 rounded-xl bg-[#F3F4F8]" role="tablist" aria-label="Restaurant sign in method">
                <button type="button" @click="loginMode = 'email'" :aria-selected="loginMode === 'email'"
                    :class="loginMode === 'email' ? 'bg-white text-primary shadow-sm' : 'text-[#6E7191]'"
                    class="h-10 rounded-lg text-sm font-semibold">Email &amp; Password</button>
                <button v-if="restaurantPortalMode" type="button" @click="loginMode = 'pin'" :aria-selected="loginMode === 'pin'"
                    :class="loginMode === 'pin' ? 'bg-white text-primary shadow-sm' : 'text-[#6E7191]'"
                    class="h-10 rounded-lg text-sm font-semibold">PIN Login</button>
            </div>
            <form @submit.prevent="login">
                <template v-if="loginMode === 'email'">
                    <div class="mb-4">
                        <label for="formEmail" class="text-sm capitalize mb-1 text-heading">{{ $t('label.email') }}</label>
                        <input type="email" :class="errors.email ? 'invalid' : ''" v-model="form.email"
                            class="w-full h-12 rounded-lg border px-4 border-[#D9DBE9]" id="formEmail" autocomplete="username">
                        <small class="db-field-alert" v-if="errors.email">{{ errors.email[0] }}</small>
                    </div>
                    <div class="mb-4">
                        <label for="formPassword" class="text-sm capitalize mb-1 text-heading">{{ $t('label.password') }}</label>
                        <input autocomplete="current-password" type="password" :class="errors.password ? 'invalid' : ''"
                            v-model="form.password" class="w-full h-12 rounded-lg border px-4 border-[#D9DBE9]" id="formPassword">
                        <small class="db-field-alert" v-if="errors.password">{{ errors.password[0] }}</small>
                    </div>
                </template>
                <div v-else class="mb-4">
                    <label for="formPin" class="text-sm capitalize mb-1 text-heading">6-digit restaurant PIN</label>
                    <input id="formPin" v-model="form.pin" type="password" inputmode="numeric" pattern="[0-9]{6}"
                        maxlength="6" autocomplete="one-time-code" placeholder="••••••"
                        :class="errors.pin ? 'invalid' : ''" class="w-full h-12 rounded-lg border px-4 border-[#D9DBE9] text-center tracking-[0.5em]">
                    <small class="db-field-alert" v-if="errors.pin">{{ errors.pin[0] }}</small>
                    <p class="mt-2 text-xs text-[#6E7191]">PIN access must be enabled by your restaurant administrator.</p>
                </div>
                <div class="flex items-center justify-between mb-6">
                    <div class="db-field-checkbox p-0">
                        <div class="custom-checkbox w-3 h-3">
                            <input type="checkbox" id="checkbox2" class="custom-checkbox-field">
                            <i
                                class="fa-solid fa-check custom-checkbox-icon leading-[9px] text-[9px] rounded-[3px] border-[#6E7191]"></i>
                        </div>
                        <label for="checkbox2" class="db-field-label text-xs text-heading">
                            {{ $t('label.remember_me') }}
                        </label>
                    </div>
                    <router-link :to="{ name: 'auth.forgetPassword' }"
                        class="capitalize text-xs font-medium transition text-primary">
                        {{ $t('button.forget_password') }}
                    </router-link>
                </div>
                <button type="submit"
                    class="w-full h-12 text-center capitalize font-medium rounded-3xl mb-6 text-white bg-primary">
                    {{ $t('button.login') }}
                </button>
                <div v-if="socialLoginProviders.length > 0" class="flex items-center gap-3 mb-4">
                    <span class="w-full h-[1px] bg-gradient-to-r from-[#FFFFFF] to-[#D9DBE9]"></span>
                    <span class="text-sm">Or</span>
                    <span class="w-full h-[1px] bg-gradient-to-l from-[#FFFFFF] to-[#D9DBE9]"></span>
                </div>
                <div v-if="socialLoginProviders.length > 0" class="flex justify-center flex-wrap gap-[10px] mb-6">
                    <div v-for="socialLoginProvider in socialLoginProviders" :key="socialLoginProvider.id"
                        @click.prevent="socialLogin(socialLoginProvider.slug)"
                        class="flex items-center justify-center gap-1.5 bg-[#F7F7FC] px-3 h-10 rounded-lg cursor-pointer">
                        <img class="h-6 w-6 rounded-full" :src="socialLoginProvider.image"
                            :alt="socialLoginProvider.name" />
                        <span class="font-medium text-text">{{ $t('label.' + socialLoginProvider.slug) }}</span>
                    </div>
                </div>
                <div class="flex items-center justify-center gap-2 mb-4">
                    <span class="text-xs text-[#6E7191]">{{ $t('message.have_account') }}</span>
                    <router-link :to="{ name: 'auth.signupPhone' }" class="text-xs font-medium text-primary">
                        {{ $t('button.signup') }}
                    </router-link>
                </div>

                <div v-if="enums.activityEnum.ENABLE == setting.site_guest_login">
                    <p class="text-sm uppercase text-center mb-3 text-[#6E7191]">{{ $t('label.or') }}</p>
                    <router-link :to="{ name: 'auth.guestLogin' }"
                        class="w-full h-12 leading-[46px] text-center capitalize font-medium rounded-3xl border text-primary border-primary bg-white">
                        {{ $t('button.login_as_guest') }}
                    </router-link>
                </div>
            </form>
        </div>

        <div v-if="demo === 'true' || demo === 'TRUE' || demo === 'True' || demo === '1' || demo === 1"
            class="container max-w-[360px] py-6 p-4 sm:px-6 shadow-xs rounded-2xl bg-white">
            <h2 class="mb-6 text-center text-lg font-medium text-heading">{{ $t('message.for_quick_demo') }}</h2>
            <nav class="grid grid-cols-2 gap-3">
                <button @click.prevent="setupCredit('admin')"
                    class="click-to-prop w-full h-10 leading-10 rounded-lg text-center text-sm capitalize text-white bg-orange-500"
                    id="adminClick">
                    {{ $t('label.admin') }}
                </button>
                <button @click.prevent="setupCredit('customer')"
                    class="click-to-prop w-full h-10 leading-10 rounded-lg text-center text-sm capitalize text-white bg-emerald-500"
                    id="customerClick">
                    {{ $t('label.customer') }}
                </button>
                <button @click.prevent="setupCredit('branchManager')"
                    class="click-to-prop w-full h-10 leading-10 rounded-lg text-center text-sm capitalize text-white bg-sky-600"
                    id="branchManagerClick">
                    {{ $t('label.branch_manager') }}
                </button>
                <button @click.prevent="setupCredit('posOperator')"
                    class="click-to-prop w-full h-10 leading-10 rounded-lg text-center text-sm capitalize text-white bg-purple-500"
                    id="posOperatorClick">
                    {{ $t('label.pos_operator') }}
                </button>
                <button @click.prevent="setupCredit('chef')"
                    class="click-to-prop w-full h-10 leading-10 rounded-lg text-center text-sm capitalize text-white bg-blue-500"
                    id="chefClick">
                    {{ $t('label.chef_kitchen') }}
                </button>
            </nav>
        </div>
    </section>
</template>

<script>
import router from "../../../router";
import LoadingComponent from "../components/LoadingComponent";
import alertService from "../../../services/alertService";
import appService from "../../../services/appService";
import ENV from "../../../config/env";
import activityEnum from "../../../enums/modules/activityEnum";
import statusEnum from "../../../enums/modules/statusEnum";

export default {
    name: "LoginComponent",
    components: { LoadingComponent },
    data() {
        return {
            loading: {
                isActive: false,
            },
            form: {
                email: "",
                password: "",
                pin: ""
            },
            loginMode: 'email',
            restaurantPortalMode: window.RESTAURANT_PORTAL_MODE === true,
            errors: {},
            permissions: {},
            firstMenu: null,
            demo: ENV.DEMO,
            enums: {
                activityEnum: activityEnum
            },
            socialLoginProviders: [],
        }
    },
    mounted() {
        this.loading.isActive = true;
        this.$store.dispatch('frontendSocialLogin/lists', { status: statusEnum.ACTIVE }).then(res => {
            this.socialLoginProviders = res.data.data;
            this.loading.isActive = false;
        }).catch((err) => {
            this.loading.isActive = false;
            alertService.error(err.response.data.message);
        });
    },
    computed: {
        carts: function () {
            return this.$store.getters['frontendCart/lists'];
        },
        setting: function () {
            return this.$store.getters['frontendSetting/lists']
        },
        permission: function () {
            return this.$store.getters.authPermission;
        },
    },
    methods: {
        login: function () {
            try {
                this.loading.isActive = true;
                const credentials = this.loginMode === 'pin' ? { pin: this.form.pin } : { email: this.form.email, password: this.form.password };
                this.$store.dispatch('login', credentials).then((res) => {
                    this.loading.isActive = false;
                    alertService.success(res.data.message);
                    appService.recursiveRouter(router.options.routes, this.$store.getters.authPermission);
                    const defaultPermission = res.data.defaultPermission;
                    if (defaultPermission && defaultPermission.url) {
                        const adminRoute = router.getRoutes()
                            .filter(r =>
                                r.meta.isFrontend === false &&
                                r.meta.permissionUrl === defaultPermission.url &&
                                r.name
                            )
                            .sort((a, b) => a.path.length - b.path.length)[0];
                        router.push(adminRoute && adminRoute.name
                            ? { name: adminRoute.name }
                            : { name: 'admin.dashboard' }
                        );
                    } else {
                        router.push({ name: "admin.dashboard" });
                    }
                }).catch((err) => {
                    this.loading.isActive = false;
                    this.errors = err.response.data.errors;
                })
            } catch (err) {
                this.loading.isActive = false;
            }
        },
        close: function () {
            this.errors = {}
        },
        setupCredit: function (e) {
            if (e === 'admin') {
                this.form.email = 'admin@example.com';
                this.form.password = '123456';
            } else if (e === 'customer') {
                this.form.email = 'customer@example.com';
                this.form.password = '123456';
            } else if (e === 'branchManager') {
                this.form.email = 'branchmanager@example.com';
                this.form.password = '123456';
            } else if (e === 'posOperator') {
                this.form.email = 'posoperator@example.com';
                this.form.password = '123456';
            } else if (e === 'chef') {
                this.form.email = 'chef@example.com';
                this.form.password = '123456';
            }
        },
        socialLogin: function (provider) {
            this.loading.isActive = true;
            this.$store.dispatch("socialLogin", provider).then((res) => {
                window.location.href = res.data.url;
            }).catch((err) => {
                this.loading.isActive = false;
                alertService.error(err.response.data.message);
            });
        },
    }
}
</script>