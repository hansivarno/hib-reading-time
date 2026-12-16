(() => {
    const cfg = window.hibeBlocks['hib-reading-time'];
    const {createElement: h, Fragment} = wp.element;
    const {InspectorControls, MediaUpload, MediaUploadCheck, useBlockProps} = wp.blockEditor;
    const {PanelBody, SelectControl, TextControl, TextareaControl, ToggleControl, Button} = wp.components;
    const Preview = wp.serverSideRender.ServerSideRender || wp.serverSideRender;
    const types = {media:'number',number:'number',checkbox:'boolean',post_types:'array'};
    const attributes = Object.fromEntries(Object.entries(cfg.fields).map(([key,f])=>[key,{type:types[f.type] || 'string'}]));
    wp.blocks.registerBlockType(cfg.name, {
        apiVersion:3, title:cfg.title, category:'widgets', attributes,
        icon:h('img',{src:cfg.icon,alt:'',width:24,height:24}), supports:{html:false},
        edit({attributes:attrs, setAttributes}) {
            const preview = wp.element.useRef(null);
            wp.element.useEffect(() => {
                const host = preview.current;
                if (!host) return;
                const doc = host.ownerDocument;
                const onRender = entries => {
                    // Only react to a new server-rendered component, never a timer tick.
                    if (entries.some(entry => Array.from(entry.addedNodes).some(node =>
                        node.nodeType === 1 && (node.matches('.hibe-ba,.hibe-oh,.hibe-count,.hiblu') ||
                        node.querySelector('.hibe-ba,.hibe-oh,.hibe-count,.hiblu'))))) {
                        doc.dispatchEvent(new doc.defaultView.CustomEvent('hibe:preview', {detail:{root:host}}));
                    }
                };
                const observer = new MutationObserver(onRender);
                observer.observe(host, {childList:true,subtree:true});
                return () => observer.disconnect();
            }, []);
            const values = {...cfg.defaults,...attrs};
            const sections = new Map();
            for (const [key, f] of Object.entries(cfg.fields)) {
                const group = f.group || cfg.title;
                if (!sections.has(group)) sections.set(group,[]);
                const add = node => sections.get(group).push(node);
                const change = v => setAttributes({...((key === 'design' && cfg.presets[v]) || {}), [key]:v});
                const value = values[key];
                const common = {key, label:f.label,help:f.help, onChange:change, __nextHasNoMarginBottom:true, __next40pxDefaultSize:true};
                if (f.type === 'checkbox') add(h(ToggleControl,{...common,checked:!!value}));
                else if (f.type === 'select') add(h(SelectControl,{...common,value,options:Object.entries(f.options).map(([v,label])=>({value:v,label}))}));
                else if (f.type === 'textarea') add(h(TextareaControl,{...common,value}));
                else if (f.type === 'media') add(h('div',{key},h('p',null,f.label),
                    h(MediaUploadCheck,null,h(MediaUpload,{allowedTypes:['image'],value,onSelect:m=>change(m.id),render:({open})=>h(Button,{variant:'secondary',onClick:open},cfg.choose)})),
                    value ? h(Button,{variant:'tertiary',onClick:()=>change(0)},cfg.remove+' #'+value) : null));
                else add(h(TextControl,{...common, value, type:['ids','post_types'].includes(f.type)?'text':f.type,
                    min:f.min,max:f.max,step:f.step,onChange:v=>change(f.type==='number' ? (v===''?undefined:Number(v)) : f.type==='post_types'?v.split(','):v)}));
            }
            return h(Fragment,null,
                h(InspectorControls,null,...[...sections.entries()].map(([title,nodes],i)=>h(PanelBody,{title,key:title,initialOpen:i===0},...nodes))),
                h('div',useBlockProps({ref:preview}),h('div',{style:{display:'flex',gap:8,alignItems:'center',fontSize:14,marginBottom:8}},
                    h('img',{src:cfg.icon,alt:'',width:26,height:26}),cfg.title),
                    h(Preview,{block:cfg.name,attributes:attrs,httpMethod:'POST',EmptyResponsePlaceholder:()=>h('p',null,cfg.hint)})));
        }, save:()=>null
    });
})();
