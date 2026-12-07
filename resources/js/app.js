import { WebHaptics } from 'web-haptics';
window.haptics = new WebHaptics();

import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
gsap.registerPlugin(ScrollTrigger);
window.gsap = gsap;
window.ScrollTrigger = ScrollTrigger;

import Lenis from 'lenis';
window.Lenis = Lenis;

import Swiper from 'swiper';
import { Autoplay, EffectCoverflow, Pagination } from 'swiper/modules';
import 'swiper/css';
import 'swiper/css/effect-coverflow';
import 'swiper/css/pagination';
Swiper.use([Autoplay, EffectCoverflow, Pagination]);
window.Swiper = Swiper;
